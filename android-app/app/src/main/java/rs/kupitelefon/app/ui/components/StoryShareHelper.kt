package rs.kupitelefon.app.ui.components

import android.content.Context
import android.content.Intent
import androidx.core.content.FileProvider
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import rs.kupitelefon.app.BuildConfig
import java.io.File
import java.net.HttpURLConnection
import java.net.URL

/**
 * Preuzima gotovu 9:16 Story sliku sa servera (/oglas_story.php?id=...)
 * i otvara Android meni za deljenje (Instagram Story, Viber, WhatsApp…).
 */
object StoryShareHelper {

    fun buildStoryUrl(adId: Int, explicitUrl: String = ""): String {
        if (explicitUrl.isNotBlank()) return explicitUrl
        val base = BuildConfig.API_BASE_URL.trimEnd('/')
        return "$base/oglas_story.php?id=$adId"
    }

    suspend fun shareAdStory(
        context: Context,
        adId: Int,
        title: String,
        adUrl: String = "",
        explicitStoryUrl: String = "",
    ): Result<Unit> = runCatching {
        val storyUrl = buildStoryUrl(adId, explicitStoryUrl)
        val file = withContext(Dispatchers.IO) {
            val dir = File(context.cacheDir, "share").apply { mkdirs() }
            val dest = File(dir, "kupitelefon_story_$adId.jpg")
            val conn = (URL(storyUrl).openConnection() as HttpURLConnection).apply {
                connectTimeout = 15_000
                readTimeout = 20_000
                requestMethod = "GET"
                setRequestProperty("User-Agent", "KupiTelefon-Android/${BuildConfig.VERSION_NAME}")
            }
            try {
                val code = conn.responseCode
                if (code !in 200..299) {
                    throw IllegalStateException("Story slika nije dostupna (HTTP $code).")
                }
                conn.inputStream.use { input ->
                    dest.outputStream().use { output ->
                        input.copyTo(output)
                    }
                }
            } finally {
                conn.disconnect()
            }
            if (!dest.exists() || dest.length() < 1000L) {
                throw IllegalStateException("Story slika je prazna.")
            }
            dest
        }

        val uri = FileProvider.getUriForFile(
            context,
            "${context.packageName}.fileprovider",
            file,
        )
        val link = adUrl.ifBlank { "${BuildConfig.API_BASE_URL.trimEnd('/')}/oglas/$adId" }
        val caption = buildString {
            if (title.isNotBlank()) append(title).append("\n")
            append(link)
        }
        val intent = Intent(Intent.ACTION_SEND).apply {
            type = "image/jpeg"
            putExtra(Intent.EXTRA_STREAM, uri)
            putExtra(Intent.EXTRA_TEXT, caption)
            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
        }
        val chooser = Intent.createChooser(intent, "Podeli na Story / Viber / WhatsApp").apply {
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        }
        context.startActivity(chooser)
    }
}
