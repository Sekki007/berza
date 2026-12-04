package rs.kupitelefon.app

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.IntentSenderRequest
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.core.content.ContextCompat
import com.google.android.play.core.appupdate.AppUpdateManager
import com.google.android.play.core.appupdate.AppUpdateManagerFactory
import com.google.android.play.core.appupdate.AppUpdateOptions
import com.google.android.play.core.install.InstallStateUpdatedListener
import com.google.android.play.core.install.model.AppUpdateType
import com.google.android.play.core.install.model.InstallStatus
import com.google.android.play.core.install.model.UpdateAvailability
import rs.kupitelefon.app.navigation.KupiTelefonRoot
import rs.kupitelefon.app.ui.theme.KupiTelefonTheme
import rs.kupitelefon.app.ui.theme.ThemeMode
import rs.kupitelefon.app.ui.theme.ThemePreference

class MainActivity : ComponentActivity() {

    private val pendingDeepLink = mutableStateOf<Uri?>(null)
    private var appUpdateManager: AppUpdateManager? = null

    private val requestNotifPermission = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { /* optional grant */ }

    private val inAppUpdateLauncher = registerForActivityResult(
        ActivityResultContracts.StartIntentSenderForResult()
    ) { /* korisnik prihvatio ili odložio ažuriranje */ }

    private val installStateListener = InstallStateUpdatedListener { state ->
        if (state.installStatus() == InstallStatus.DOWNLOADED) {
            runCatching { appUpdateManager?.completeUpdate() }
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        captureDeepLink(intent)
        askNotificationPermissionIfNeeded()
        initInAppUpdate()

        ThemePreference.init(this)
        val app = application as KupiTelefonApp
        setContent {
            val themeMode by ThemePreference.mode.collectAsState()
            val isDark = when (themeMode) {
                ThemeMode.LIGHT -> false
                ThemeMode.DARK -> true
                ThemeMode.SYSTEM -> androidx.compose.foundation.isSystemInDarkTheme()
            }
            androidx.compose.runtime.LaunchedEffect(isDark) {
                val style = if (isDark) {
                    androidx.activity.SystemBarStyle.dark(android.graphics.Color.TRANSPARENT)
                } else {
                    androidx.activity.SystemBarStyle.light(android.graphics.Color.TRANSPARENT, android.graphics.Color.TRANSPARENT)
                }
                enableEdgeToEdge(statusBarStyle = style, navigationBarStyle = style)
            }
            KupiTelefonTheme(darkTheme = isDark) {
                KupiTelefonRoot(
                    repository = app.repository,
                    deepLinkUri = pendingDeepLink.value,
                    onDeepLinkConsumed = { pendingDeepLink.value = null },
                    onCheckForUpdate = ::checkForPlayUpdateManual,
                )
            }
        }
    }

    override fun onResume() {
        super.onResume()
        runCatching {
            appUpdateManager?.appUpdateInfo?.addOnSuccessListener { info ->
                if (info.installStatus() == InstallStatus.DOWNLOADED) {
                    appUpdateManager?.completeUpdate()
                }
            }
        }
    }

    override fun onDestroy() {
        runCatching { appUpdateManager?.unregisterListener(installStateListener) }
        super.onDestroy()
    }

    private fun initInAppUpdate() {
        runCatching {
            val manager = AppUpdateManagerFactory.create(this)
            appUpdateManager = manager
            manager.registerListener(installStateListener)
            manager.appUpdateInfo.addOnSuccessListener { info ->
                if (info.updateAvailability() == UpdateAvailability.UPDATE_AVAILABLE &&
                    info.isUpdateTypeAllowed(AppUpdateType.FLEXIBLE)
                ) {
                    runCatching {
                        manager.startUpdateFlowForResult(
                            info,
                            inAppUpdateLauncher,
                            AppUpdateOptions.newBuilder(AppUpdateType.FLEXIBLE).build(),
                        )
                    }
                } else if (info.installStatus() == InstallStatus.DOWNLOADED) {
                    runCatching { manager.completeUpdate() }
                }
            }
        }
    }

    private fun checkForPlayUpdateManual() {
        val manager = appUpdateManager ?: AppUpdateManagerFactory.create(this).also { appUpdateManager = it }
        runCatching {
            manager.appUpdateInfo
                .addOnSuccessListener { info ->
                    when {
                        info.installStatus() == InstallStatus.DOWNLOADED -> {
                            android.widget.Toast.makeText(this, "Ažuriranje je spremno — završavam instalaciju…", android.widget.Toast.LENGTH_SHORT).show()
                            runCatching { manager.completeUpdate() }
                        }
                        info.updateAvailability() == UpdateAvailability.UPDATE_AVAILABLE &&
                            info.isUpdateTypeAllowed(AppUpdateType.FLEXIBLE) -> {
                            runCatching {
                                manager.startUpdateFlowForResult(
                                    info,
                                    inAppUpdateLauncher,
                                    AppUpdateOptions.newBuilder(AppUpdateType.FLEXIBLE).build(),
                                )
                            }
                        }
                        else -> {
                            android.widget.Toast.makeText(
                                this,
                                "Koristiš najnoviju verziju (v${BuildConfig.VERSION_NAME}).",
                                android.widget.Toast.LENGTH_SHORT,
                            ).show()
                        }
                    }
                }
                .addOnFailureListener {
                    android.widget.Toast.makeText(
                        this,
                        "Otvaram Google Play prodavnicu za proveru…",
                        android.widget.Toast.LENGTH_SHORT,
                    ).show()
                    runCatching {
                        startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://play.google.com/store/apps/details?id=${packageName}")))
                    }
                }
        }.onFailure {
            android.widget.Toast.makeText(this, "Verzija: v${BuildConfig.VERSION_NAME}", android.widget.Toast.LENGTH_SHORT).show()
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        captureDeepLink(intent)
    }

    private fun captureDeepLink(intent: Intent?) {
        val uri = intent?.data ?: return
        if (uri.scheme == "https" && uri.host?.contains("kupitelefon.rs") == true) {
            pendingDeepLink.value = uri
        }
    }

    private fun askNotificationPermissionIfNeeded() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.TIRAMISU) return
        val granted = ContextCompat.checkSelfPermission(
            this,
            Manifest.permission.POST_NOTIFICATIONS,
        ) == PackageManager.PERMISSION_GRANTED
        if (!granted) {
            requestNotifPermission.launch(Manifest.permission.POST_NOTIFICATIONS)
        }
    }
}
