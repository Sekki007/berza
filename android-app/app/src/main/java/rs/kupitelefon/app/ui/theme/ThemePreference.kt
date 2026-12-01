package rs.kupitelefon.app.ui.theme

import android.content.Context
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow

enum class ThemeMode(val key: String, val label: String) {
    SYSTEM("system", "Sistemski"),
    LIGHT("light", "Svetli"),
    DARK("dark", "Tamni"),
}

object ThemePreference {
    private const val PREFS_NAME = "kt_ui_prefs"
    private const val KEY_THEME = "theme_mode"

    private val _mode = MutableStateFlow(ThemeMode.SYSTEM)
    val mode: StateFlow<ThemeMode> = _mode.asStateFlow()

    fun init(context: Context) {
        val raw = context.applicationContext
            .getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
            .getString(KEY_THEME, ThemeMode.SYSTEM.key)
        _mode.value = ThemeMode.entries.firstOrNull { it.key == raw } ?: ThemeMode.SYSTEM
    }

    fun setMode(context: Context, mode: ThemeMode) {
        _mode.value = mode
        context.applicationContext
            .getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
            .edit()
            .putString(KEY_THEME, mode.key)
            .apply()
    }
}
