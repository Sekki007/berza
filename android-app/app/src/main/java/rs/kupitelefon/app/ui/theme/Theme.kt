package rs.kupitelefon.app.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.graphics.Color

val KtGreen = Color(0xFF247238)
val KtGreenDark = Color(0xFF1B5A2B)
val KtGreenSoft = Color(0xFFE8F5E9)
val KtYellow = Color(0xFFF5C518)
val KtYellowSoft = Color(0xFFFFF8DB)
val KtYellowText = Color(0xFF5C4500)
val KtBlueVerified = Color(0xFF0B63B8)
val KtRed = Color(0xFFE53935)
val KtSurfaceBg = Color(0xFFF4F6F8)
val KtTextPrimary = Color(0xFF1C242B)
val KtTextMuted = Color(0xFF525D68)
val KtBorder = Color(0xFFE2E8F0)

val LocalIsDarkTheme = staticCompositionLocalOf { false }

private val LightColors = lightColorScheme(
    primary = KtGreen,
    onPrimary = Color.White,
    primaryContainer = KtGreenSoft,
    onPrimaryContainer = KtGreenDark,
    secondary = KtYellow,
    onSecondary = KtTextPrimary,
    secondaryContainer = KtGreenSoft,
    onSecondaryContainer = KtGreenDark,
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

// OLED-friendly, KP-inspired ultra-clean Dark Mode palette
private val DarkColors = darkColorScheme(
    primary = Color(0xFF34D399),
    onPrimary = Color(0xFF032315),
    primaryContainer = Color(0xFF123022),
    onPrimaryContainer = Color(0xFF86EFAC),
    secondary = KtYellow,
    onSecondary = Color(0xFF1C1917),
    secondaryContainer = Color(0xFF123022),
    onSecondaryContainer = Color(0xFF86EFAC),
    tertiary = Color(0xFF60A5FA),
    onTertiary = Color(0xFF0C192C),
    background = Color(0xFF0A0D10),
    onBackground = Color(0xFFF3F6FA),
    surface = Color(0xFF161B20),
    onSurface = Color(0xFFF3F6FA),
    surfaceVariant = Color(0xFF20262E),
    onSurfaceVariant = Color(0xFF9AA4B2),
    outline = Color(0xFF262E38),
    error = Color(0xFFF87171),
    onError = Color(0xFF450A0A),
)

/** Adaptivne boje koje izgledaju kristalno čisto i u svetlom i u tamnom režimu. */
object KtSemanticColors {
    @Composable
    fun amberContainer(): Color = if (LocalIsDarkTheme.current) Color(0xFF332608) else KtYellowSoft

    @Composable
    fun amberContent(): Color = if (LocalIsDarkTheme.current) Color(0xFFFCD34D) else KtYellowText

    @Composable
    fun redContainer(): Color = if (LocalIsDarkTheme.current) Color(0xFF3B1518) else Color(0xFFFEE2E2)

    @Composable
    fun redContent(): Color = if (LocalIsDarkTheme.current) Color(0xFFFCA5A5) else Color(0xFFB91C1C)

    @Composable
    fun blueContainer(): Color = if (LocalIsDarkTheme.current) Color(0xFF102A43) else Color(0xFFE0F2FE)

    @Composable
    fun blueContent(): Color = if (LocalIsDarkTheme.current) Color(0xFF7DD3FC) else Color(0xFF0369A1)

    @Composable
    fun priceAccent(): Color = if (LocalIsDarkTheme.current) Color(0xFF4ADE80) else KtGreen
}

@Composable
fun KupiTelefonTheme(
    darkTheme: Boolean = isSystemInDarkTheme(),
    content: @Composable () -> Unit,
) {
    CompositionLocalProvider(LocalIsDarkTheme provides darkTheme) {
        MaterialTheme(
            colorScheme = if (darkTheme) DarkColors else LightColors,
            content = content,
        )
    }
}
