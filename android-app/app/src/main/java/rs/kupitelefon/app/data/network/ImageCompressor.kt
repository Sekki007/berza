package rs.kupitelefon.app.data.network

import android.content.Context
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.graphics.Matrix
import android.media.ExifInterface
import android.net.Uri
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.asRequestBody
import java.io.File
import java.io.FileOutputStream
import kotlin.math.max
import kotlin.math.roundToInt

/**
 * Downscales, rotates, and JPEG-compresses selected gallery/camera images on-device
 * before uploading so mobile uploads are fast and lightweight.
 */
object ImageCompressor {
    private const val MAX_EDGE = 1600
    private const val JPEG_QUALITY = 82

    private fun readExifRotation(context: Context, uri: Uri): Float {
        return runCatching {
            context.contentResolver.openInputStream(uri)?.use { stream ->
                val exif = ExifInterface(stream)
                when (exif.getAttributeInt(ExifInterface.TAG_ORIENTATION, ExifInterface.ORIENTATION_NORMAL)) {
                    ExifInterface.ORIENTATION_ROTATE_90 -> 90f
                    ExifInterface.ORIENTATION_ROTATE_180 -> 180f
                    ExifInterface.ORIENTATION_ROTATE_270 -> 270f
                    else -> 0f
                }
            } ?: 0f
        }.getOrDefault(0f)
    }

    suspend fun rotateImageToCache(
        context: Context,
        uri: Uri,
        degrees: Float,
    ): Uri? = withContext(Dispatchers.IO) {
        runCatching {
            val cr = context.contentResolver
            val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
            cr.openInputStream(uri)?.use { BitmapFactory.decodeStream(it, null, bounds) }
            if (bounds.outWidth <= 0 || bounds.outHeight <= 0) return@runCatching null

            var sample = 1
            val longest = max(bounds.outWidth, bounds.outHeight)
            while (longest / sample > MAX_EDGE * 2) {
                sample *= 2
            }

            val decoded = cr.openInputStream(uri)?.use {
                BitmapFactory.decodeStream(it, null, BitmapFactory.Options().apply { inSampleSize = sample })
            } ?: return@runCatching null

            val totalAngle = (readExifRotation(context, uri) + degrees) % 360f
            val matrix = Matrix().apply {
                if (totalAngle != 0f) postRotate(totalAngle)
            }
            val rotated = Bitmap.createBitmap(decoded, 0, 0, decoded.width, decoded.height, matrix, true)
            if (rotated != decoded) decoded.recycle()

            val outDir = File(context.cacheDir, "uploads").apply { mkdirs() }
            val outFile = File(outDir, "rot_${System.currentTimeMillis()}.jpg")
            FileOutputStream(outFile).use { fos ->
                rotated.compress(Bitmap.CompressFormat.JPEG, 90, fos)
            }
            rotated.recycle()
            Uri.fromFile(outFile)
        }.getOrNull()
    }

    suspend fun downloadAndRotateToCache(
        context: Context,
        imageUrl: String,
        degrees: Float,
    ): Uri? = withContext(Dispatchers.IO) {
        runCatching {
            val conn = java.net.URL(imageUrl).openConnection().apply {
                connectTimeout = 8000
                readTimeout = 8000
            }
            val bytes = conn.getInputStream().use { it.readBytes() }
            val decoded = BitmapFactory.decodeByteArray(bytes, 0, bytes.size) ?: return@runCatching null
            val matrix = Matrix().apply {
                if (degrees % 360f != 0f) postRotate(degrees % 360f)
            }
            val rotated = Bitmap.createBitmap(decoded, 0, 0, decoded.width, decoded.height, matrix, true)
            if (rotated != decoded) decoded.recycle()

            val outDir = File(context.cacheDir, "uploads").apply { mkdirs() }
            val outFile = File(outDir, "rot_remote_${System.currentTimeMillis()}.jpg")
            FileOutputStream(outFile).use { fos ->
                rotated.compress(Bitmap.CompressFormat.JPEG, 90, fos)
            }
            rotated.recycle()
            Uri.fromFile(outFile)
        }.getOrNull()
    }

    suspend fun toMultipartPart(
        context: Context,
        uri: Uri,
        index: Int,
    ): MultipartBody.Part? = withContext(Dispatchers.IO) {
        runCatching {
            val cr = context.contentResolver
            val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
            cr.openInputStream(uri)?.use { BitmapFactory.decodeStream(it, null, bounds) }
            if (bounds.outWidth <= 0 || bounds.outHeight <= 0) return@runCatching null

            var sample = 1
            val longest = max(bounds.outWidth, bounds.outHeight)
            while (longest / sample > MAX_EDGE * 2) {
                sample *= 2
            }

            val decodeOpts = BitmapFactory.Options().apply { inSampleSize = sample }
            val decoded = cr.openInputStream(uri)?.use {
                BitmapFactory.decodeStream(it, null, decodeOpts)
            } ?: return@runCatching null

            val exifRot = readExifRotation(context, uri)
            val oriented = if (exifRot != 0f) {
                val m = Matrix().apply { postRotate(exifRot) }
                Bitmap.createBitmap(decoded, 0, 0, decoded.width, decoded.height, m, true)
                    .also { if (it != decoded) decoded.recycle() }
            } else {
                decoded
            }

            val w = oriented.width
            val h = oriented.height
            val scale = if (max(w, h) > MAX_EDGE) MAX_EDGE.toFloat() / max(w, h).toFloat() else 1f
            val finalBitmap = if (scale < 1f) {
                Bitmap.createScaledBitmap(
                    oriented,
                    (w * scale).roundToInt().coerceAtLeast(1),
                    (h * scale).roundToInt().coerceAtLeast(1),
                    true
                ).also { if (it != oriented) oriented.recycle() }
            } else {
                oriented
            }

            val outDir = File(context.cacheDir, "uploads").apply { mkdirs() }
            val outFile = File(outDir, "ad_photo_${System.currentTimeMillis()}_$index.jpg")
            FileOutputStream(outFile).use { fos ->
                finalBitmap.compress(Bitmap.CompressFormat.JPEG, JPEG_QUALITY, fos)
            }
            finalBitmap.recycle()

            val body = outFile.asRequestBody("image/jpeg".toMediaType())
            MultipartBody.Part.createFormData("images[]", outFile.name, body)
        }.getOrNull()
    }
}
