package rs.kupitelefon.app.push

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import androidx.core.app.NotificationCompat
import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import rs.kupitelefon.app.KupiTelefonApp
import rs.kupitelefon.app.MainActivity
import rs.kupitelefon.app.R

class KupiTelefonMessagingService : FirebaseMessagingService() {

    override fun onNewToken(token: String) {
        super.onNewToken(token)
        val app = application as? KupiTelefonApp ?: return
        CoroutineScope(Dispatchers.IO).launch {
            app.repository.registerPushToken(token)
        }
    }

    override fun onMessageReceived(message: RemoteMessage) {
        super.onMessageReceived(message)
        val title = message.notification?.title ?: message.data["title"] ?: "KupiTelefon"
        val body = message.notification?.body ?: message.data["body"] ?: "Imaš novo obaveštenje."
        val link = message.data["url"] ?: message.data["link"] ?: ""
        val channelId = if (message.data["type"] == "message" || link.contains("poruke")) {
            CHANNEL_MESSAGES
        } else {
            CHANNEL_GENERAL
        }

        showNotification(title, body, link, channelId)
    }

    private fun showNotification(title: String, body: String, link: String, channelId: String) {
        val intent = Intent(this, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP
            if (link.isNotBlank()) {
                val full = if (link.startsWith("http")) link else "https://kupitelefon.rs$link"
                data = Uri.parse(full)
                action = Intent.ACTION_VIEW
            }
        }
        val pi = PendingIntent.getActivity(
            this,
            System.currentTimeMillis().toInt(),
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )

        val notif = NotificationCompat.Builder(this, channelId)
            .setSmallIcon(R.mipmap.ic_launcher)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setAutoCancel(true)
            .setContentIntent(pi)
            .build()

        val nm = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        nm.notify(System.currentTimeMillis().toInt(), notif)
    }

    companion object {
        const val CHANNEL_MESSAGES = "kt_messages"
        const val CHANNEL_GENERAL = "kt_general"

        fun createChannels(context: Context) {
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
            val nm = context.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
            val msgChannel = NotificationChannel(
                CHANNEL_MESSAGES,
                "Poruke",
                NotificationManager.IMPORTANCE_HIGH,
            ).apply {
                description = "Obaveštenja o novim porukama kupaca i prodavaca"
            }
            val generalChannel = NotificationChannel(
                CHANNEL_GENERAL,
                "Obaveštenja",
                NotificationManager.IMPORTANCE_DEFAULT,
            ).apply {
                description = "Sačuvane pretrage i obaveštenja naloga"
            }
            nm.createNotificationChannel(msgChannel)
            nm.createNotificationChannel(generalChannel)
        }
    }
}
