package rs.kupitelefon.app.data.network

import android.content.Context
import android.graphics.Bitmap
import android.graphics.BitmapFactory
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
 * Downscales and JPEG-compresses selected gallery/camera images on-device
 * before uploading so mobile uploads are fast and lightweight.
 */
object ImageCompressor {
    private const val MAX_EDGE = 1600
    private const val JPEG_QUALITY = 82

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

            val w = decoded.width
            val h = decoded.height
            val scale = if (max(w, h) > MAX_EDGE) MAX_EDGE.toFloat() / max(w, h).toFloat() else 1f
            val finalBitmap = if (scale < 1f) {
                Bitmap.createScaledBitmap(
                    decoded,
                    (w * scale).roundToInt().coerceAtLeast(1),
                    (h * scale).roundToInt().coerceAtLeast(1),
                    true
                ).also { if (it != decoded) decoded.recycle() }
            } else {
                decoded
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
