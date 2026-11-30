package rs.kupitelefon.app.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

val KtGreen = Color(0xFF247238)
val KtGreenDark = Color(0xFF1B5A2B)
val KtGreenSoft = Color(0xFFE8F5E9)
val KtYellow = Color(0xFFF5C518)
val KtYellowSoft = Color(0xFFFFF8DB)
val KtYellowText = Color(0xFF5C4500)
val KtBlueVerified = Color(0xFF0B63B8)
val KtRed = Color(0xFFC0392B)
val KtSurfaceBg = Color(0xFFF4F6F8)
val KtTextPrimary = Color(0xFF1C242B)
val KtTextMuted = Color(0xFF525D68)
val KtBorder = Color(0xFFE2E8F0)

private val LightColors = lightColorScheme(
    primary = KtGreen,
    onPrimary = Color.White,
    primaryContainer = KtGreenSoft,
    onPrimaryContainer = KtGreenDark,
    secondary = KtYellow,
    onSecondary = KtTextPrimary,
    secondaryContainer = KtYellowSoft,
    onSecondaryContainer = KtYellowText,
    tertiary = KtBlueVerified,
    onTertiary = Color.White,
    background = KtSurfaceBg,
    onBackground = KtTextPrimary,
    surface = Color.White,
    onSurface = KtTextPrimary,
    surfaceVariant = Color(0xFFF1F5F9),
    onSurfaceVariant = KtTextMuted,
    outline = KtBorder,
    error = KtRed,
    onError = Color.White,
)

private val DarkColors = darkColorScheme(
    primary = Color(0xFF4ADE80),
    onPrimary = Color(0xFF052E16),
    primaryContainer = Color(0xFF14532D),
    onPrimaryContainer = Color(0xFFDCFCE7),
    secondary = KtYellow,
    onSecondary = Color(0xFF1C1917),
    secondaryContainer = Color(0xFF422006),
    onSecondaryContainer = Color(0xFFFEF08A),
    tertiary = Color(0xFF60A5FA),
    onTertiary = Color(0xFF0C192C),
    background = Color(0xFF0F1419),
    onBackground = Color(0xFFF1F5F9),
    surface = Color(0xFF182026),
    onSurface = Color(0xFFF1F5F9),
    surfaceVariant = Color(0xFF222D35),
    onSurfaceVariant = Color(0xFF94A3B8),
    outline = Color(0xFF334155),
    error = Color(0xFFF87171),
    onError = Color(0xFF450A0A),
)

@Composable
fun KupiTelefonTheme(
    darkTheme: Boolean = isSystemInDarkTheme(),
    content: @Composable () -> Unit,
) {
    MaterialTheme(
        colorScheme = if (darkTheme) DarkColors else LightColors,
        content = content,
    )
}
