package rs.kupitelefon.app.ui.components

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.BatteryChargingFull
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.PhotoLibrary
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.material.icons.filled.Smartphone
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.filled.Visibility
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import rs.kupitelefon.app.data.model.AdCard
import rs.kupitelefon.app.ui.theme.KtBlueVerified
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtRed
import rs.kupitelefon.app.ui.theme.KtSemanticColors
import rs.kupitelefon.app.ui.theme.KtYellow
import rs.kupitelefon.app.ui.theme.LocalIsDarkTheme
import java.util.Locale

/**
 * Čista, moderna KP-inspirisana kartica oglasa (OLED Dark & Crisp Light):
 * - Zaobljena kvadratna fotografija (110dp) sa leve strane
 * - Desno 4 jasna reda bez šuma:
 *   1. Naslov + suptilno srce gore desno
 *   2. Grad · Prodavac ✓
 *   3. Pregledi (👁️) · Vreme (🕒) · Stanje / BH% bedž
 *   4. Istaknuta cena (€ + RSD preračun)
 */
@Composable
fun AdListCard(
    ad: AdCard,
    isFavorite: Boolean,
    onClick: () -> Unit,
    onToggleFavorite: () -> Unit,
    onSellerClick: (() -> Unit)? = null,
    showSeller: Boolean = true,
    modifier: Modifier = Modifier,
) {
    val isDark = LocalIsDarkTheme.current
    val priceColor = KtSemanticColors.priceAccent()

    Card(
        onClick = onClick,
        modifier = modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(
            width = if (ad.isTop) 1.25.dp else 0.75.dp,
            color = if (ad.isTop) KtYellow.copy(alpha = if (isDark) 0.65f else 0.9f) else MaterialTheme.colorScheme.outline,
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = if (isDark) 0.dp else 1.5.dp),
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(10.dp),
            horizontalArrangement = Arrangement.spacedBy(12.dp),
            verticalAlignment = Alignment.Top,
        ) {
            // Zaobljena kvadratna fotografija (čiste ivice na sve 4 strane)
            AdThumbnail(
                imageUrl = ad.image,
                isTop = ad.isTop,
                isSold = ad.isSold,
                photoCount = ad.photoCount,
                intentBadge = intentLabel(ad.listingType),
                modifier = Modifier
                    .size(110.dp)
                    .clip(RoundedCornerShape(12.dp)),
            )

            // Desni sadržaj: jasan 4-redni ritam (heightIn da se cena nikad ne odseče kod dugačkog naslova ili većeg fonta!)
            Column(
                modifier = Modifier
                    .weight(1f)
                    .heightIn(min = 110.dp),
                verticalArrangement = Arrangement.SpaceBetween,
            ) {
                // Red 1: Naslov + čisto srce bez glomaznog kruga
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.Top,
                ) {
                    Text(
                        text = ad.title,
                        style = MaterialTheme.typography.titleSmall.copy(
                            fontWeight = FontWeight.SemiBold,
                            fontSize = 14.5.sp,
                            lineHeight = 18.5.sp,
                        ),
                        color = MaterialTheme.colorScheme.onSurface,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier
                            .weight(1f)
                            .padding(end = 6.dp),
                    )
                    Icon(
                        imageVector = if (isFavorite) Icons.Filled.Favorite else Icons.Outlined.FavoriteBorder,
                        contentDescription = if (isFavorite) "Ukloni iz omiljenih" else "Dodaj u omiljene",
                        tint = if (isFavorite) KtRed else MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier
                            .size(22.dp)
                            .clickable(onClick = onToggleFavorite),
                    )
                }

                // Red 2: Grad · Prodavac ✓
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(4.dp),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    if (ad.location.isNotBlank()) {
                        Text(
                            text = ad.location,
                            fontSize = 12.5.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                    }
                    if (showSeller && ad.sellerName.isNotBlank()) {
                        if (ad.location.isNotBlank()) {
                            Text("·", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(3.dp),
                            modifier = Modifier
                                .weight(1f, fill = false)
                                .then(
                                    if (onSellerClick != null && ad.sellerShopSlug.isNotBlank()) {
                                        Modifier.clickable { onSellerClick() }
                                    } else {
                                        Modifier
                                    }
                                ),
                        ) {
                            Text(
                                text = ad.sellerName,
                                fontSize = 12.5.sp,
                                fontWeight = FontWeight.Medium,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                            )
                            if (ad.sellerVerified) {
                                Icon(
                                    imageVector = Icons.Filled.Verified,
                                    contentDescription = "Verifikovan",
                                    tint = if (isDark) Color(0xFF60A5FA) else KtBlueVerified,
                                    modifier = Modifier.size(13.5.dp),
                                )
                            }
                        }
                    }
                }

                // Red 3: Pregledi · Vreme · Stanje/BH bedž (KP meta linija!)
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(3.dp),
                    ) {
                        Icon(
                            imageVector = Icons.Filled.Visibility,
                            contentDescription = null,
                            tint = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.size(13.dp),
                        )
                        Text(
                            text = formatCompactViews(ad.views),
                            fontSize = 11.5.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }

                    if (ad.relative.isNotBlank()) {
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(3.dp),
                        ) {
                            Icon(
                                imageVector = Icons.Filled.Schedule,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.onSurfaceVariant,
                                modifier = Modifier.size(12.5.dp),
                            )
                            Text(
                                text = ad.relative,
                                fontSize = 11.5.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                maxLines = 1,
                            )
                        }
                    }

                    if (ad.dealLabel.isNotBlank() && ad.dealPct > 0) {
                        val isTopDeal = ad.dealTier == "top"
                        MiniPill(
                            text = if (isTopDeal) "🔥 ${ad.dealLabel}" else "✓ ${ad.dealLabel}",
                            bg = if (isTopDeal) Color(0xFFFFEDD5) else Color(0xFFDCFCE7),
                            fg = if (isTopDeal) Color(0xFF9A3412) else Color(0xFF166534),
                        )
                    } else if (ad.batteryHealth != null && ad.type == "telefon") {
                        val (bhBg, bhFg) = batteryPillColors(ad.batteryHealth)
                        MiniPill(
                            text = "BH ${ad.batteryHealth}%",
                            bg = bhBg,
                            fg = bhFg,
                            icon = Icons.Filled.BatteryChargingFull,
                        )
                    } else if (ad.conditionState.isNotBlank()) {
                        val (bg, fg) = conditionPillColors(ad.conditionState)
                        MiniPill(text = ad.conditionState, bg = bg, fg = fg)
                    }
                }

                // Red 4: Velika jasna cena (€ + RSD)
                Row(
                    verticalAlignment = Alignment.Bottom,
                    horizontalArrangement = Arrangement.spacedBy(7.dp),
                ) {
                    if (ad.priceOpen) {
                        Surface(
                            color = KtSemanticColors.amberContainer(),
                            shape = RoundedCornerShape(6.dp),
                        ) {
                            Text(
                                text = ad.price.ifBlank { "Po dogovoru" },
                                color = KtSemanticColors.amberContent(),
                                fontSize = 12.5.sp,
                                fontWeight = FontWeight.ExtraBold,
                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp),
                            )
                        }
                    } else {
                        Text(
                            text = ad.price,
                            fontSize = 17.5.sp,
                            fontWeight = FontWeight.ExtraBold,
                            color = priceColor,
                            maxLines = 1,
                        )
                        if (ad.priceNote.isNotBlank()) {
                            Text(
                                text = ad.priceNote,
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                                modifier = Modifier.padding(bottom = 1.dp),
                            )
                        }
                    }
                }
            }
        }
    }
}

/**
 * Moderna 2-kolonska galerijska kartica za Grid prikaz oglasa (OLED Dark & Crisp Light).
 */
@Composable
fun AdGridCard(
    ad: AdCard,
    isFavorite: Boolean,
    onClick: () -> Unit,
    onToggleFavorite: () -> Unit,
    showSeller: Boolean = true,
    modifier: Modifier = Modifier,
) {
    val isDark = LocalIsDarkTheme.current
    val priceColor = KtSemanticColors.priceAccent()

    Card(
        onClick = onClick,
        modifier = modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(
            width = if (ad.isTop) 1.25.dp else 0.75.dp,
            color = if (ad.isTop) KtYellow.copy(alpha = if (isDark) 0.65f else 0.9f) else MaterialTheme.colorScheme.outline,
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = if (isDark) 0.dp else 1.5.dp),
    ) {
        Column {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .aspectRatio(1f / 0.9f),
            ) {
                AdThumbnail(
                    imageUrl = ad.image,
                    isTop = ad.isTop,
                    isSold = ad.isSold,
                    photoCount = ad.photoCount,
                    intentBadge = intentLabel(ad.listingType),
                    modifier = Modifier.fillMaxSize(),
                )
                Box(
                    modifier = Modifier
                        .align(Alignment.TopEnd)
                        .padding(7.dp),
                ) {
                    FavoriteIconButton(
                        isFavorite = isFavorite,
                        onClick = onToggleFavorite,
                        elevated = true,
                    )
                }
                if (ad.dealLabel.isNotBlank() && ad.dealPct > 0) {
                    val isTopDeal = ad.dealTier == "top"
                    Surface(
                        color = if (isTopDeal) Color(0xFFEA580C) else Color(0xFF16A34A),
                        shape = RoundedCornerShape(7.dp),
                        modifier = Modifier
                            .align(Alignment.BottomStart)
                            .padding(7.dp),
                    ) {
                        Text(
                            text = if (isTopDeal) "🔥 ${ad.dealLabel}" else "✓ ${ad.dealLabel}",
                            color = Color.White,
                            fontSize = 9.5.sp,
                            fontWeight = FontWeight.ExtraBold,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.5.dp),
                        )
                    }
                } else if (ad.conditionState.isNotBlank() || (ad.batteryHealth != null && ad.type == "telefon")) {
                    val label = if (ad.batteryHealth != null && ad.type == "telefon") {
                        "BH ${ad.batteryHealth}%"
                    } else {
                        ad.conditionState
                    }
                    val pillBg = if (ad.conditionState.equals("Novo", ignoreCase = true) && ad.batteryHealth == null) {
                        KtGreen.copy(alpha = 0.92f)
                    } else {
                        Color(0xCC0F172A)
                    }
                    Surface(
                        color = pillBg,
                        shape = RoundedCornerShape(7.dp),
                        modifier = Modifier
                            .align(Alignment.BottomStart)
                            .padding(7.dp),
                    ) {
                        Text(
                            text = label,
                            color = Color.White,
                            fontSize = 10.sp,
                            fontWeight = FontWeight.Bold,
                            modifier = Modifier.padding(horizontal = 7.dp, vertical = 2.5.dp),
                        )
                    }
                }
            }

            Column(
                modifier = Modifier.padding(horizontal = 10.dp, vertical = 9.dp),
                verticalArrangement = Arrangement.spacedBy(4.dp),
            ) {
                Text(
                    text = ad.title,
                    fontSize = 13.5.sp,
                    fontWeight = FontWeight.SemiBold,
                    lineHeight = 17.sp,
                    maxLines = 2,
                    minLines = 2,
                    overflow = TextOverflow.Ellipsis,
                    color = MaterialTheme.colorScheme.onSurface,
                )

                Column(verticalArrangement = Arrangement.spacedBy(1.dp)) {
                    Text(
                        text = ad.price.ifBlank { "Po dogovoru" },
                        fontSize = 16.5.sp,
                        fontWeight = FontWeight.ExtraBold,
                        color = if (ad.priceOpen) KtSemanticColors.amberContent() else priceColor,
                        maxLines = 1,
                    )
                    if (!ad.priceOpen && ad.priceNote.isNotBlank()) {
                        Text(
                            text = ad.priceNote,
                            fontSize = 10.5.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                    }
                }

                if (showSeller && ad.sellerName.isNotBlank()) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(3.dp),
                    ) {
                        Text(
                            text = ad.sellerName,
                            fontSize = 11.sp,
                            fontWeight = FontWeight.Medium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                            modifier = Modifier.weight(1f, fill = false),
                        )
                        if (ad.sellerVerified) {
                            Icon(
                                imageVector = Icons.Filled.Verified,
                                contentDescription = null,
                                tint = if (isDark) Color(0xFF60A5FA) else KtBlueVerified,
                                modifier = Modifier.size(12.dp),
                            )
                        }
                    }
                }

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(2.dp),
                        modifier = Modifier.weight(1f),
                    ) {
                        if (ad.location.isNotBlank()) {
                            Icon(
                                imageVector = Icons.Filled.LocationOn,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.75f),
                                modifier = Modifier.size(11.dp),
                            )
                        }
                        Text(
                            text = ad.location,
                            fontSize = 10.5.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                    }
                    Spacer(Modifier.width(4.dp))
                    Text(
                        text = ad.relative,
                        fontSize = 10.5.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        maxLines = 1,
                    )
                }
            }
        }
    }
}

@Composable
fun AdThumbnail(
    imageUrl: String?,
    isTop: Boolean,
    isSold: Boolean,
    photoCount: Int,
    intentBadge: String = "",
    modifier: Modifier = Modifier,
) {
    Box(
        modifier = modifier.background(MaterialTheme.colorScheme.surfaceVariant),
        contentAlignment = Alignment.Center,
    ) {
        if (!imageUrl.isNullOrBlank()) {
            AsyncImage(
                model = imageUrl,
                contentDescription = null,
                contentScale = ContentScale.Crop,
                modifier = Modifier.fillMaxSize(),
            )
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(34.dp)
                    .align(Alignment.BottomCenter)
                    .background(
                        Brush.verticalGradient(
                            colors = listOf(Color.Transparent, Color(0x66000000)),
                        )
                    ),
            )
        } else {
            Icon(
                imageVector = Icons.Filled.Smartphone,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.4f),
                modifier = Modifier.size(34.dp),
            )
        }

        if (isTop || intentBadge.isNotBlank()) {
            Row(
                modifier = Modifier
                    .align(Alignment.TopStart)
                    .padding(5.dp),
                horizontalArrangement = Arrangement.spacedBy(4.dp),
            ) {
                if (isTop) {
                    Surface(
                        color = KtYellow,
                        shape = RoundedCornerShape(6.dp),
                        shadowElevation = 1.dp,
                    ) {
                        Text(
                            text = "TOP",
                            color = Color(0xFF1C242B),
                            fontSize = 9.sp,
                            fontWeight = FontWeight.ExtraBold,
                            modifier = Modifier.padding(horizontal = 5.dp, vertical = 1.5.dp),
                        )
                    }
                }
                if (intentBadge.isNotBlank()) {
                    Surface(
                        color = Color(0xDD1E40AF),
                        shape = RoundedCornerShape(6.dp),
                    ) {
                        Text(
                            text = intentBadge.uppercase(),
                            color = Color.White,
                            fontSize = 8.5.sp,
                            fontWeight = FontWeight.ExtraBold,
                            modifier = Modifier.padding(horizontal = 5.dp, vertical = 1.5.dp),
                        )
                    }
                }
            }
        }

        if (photoCount > 1) {
            Surface(
                color = Color(0xBD0F172A),
                shape = RoundedCornerShape(99.dp),
                modifier = Modifier
                    .align(Alignment.BottomEnd)
                    .padding(5.dp),
            ) {
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(3.dp),
                    modifier = Modifier.padding(horizontal = 5.5.dp, vertical = 2.dp),
                ) {
                    Icon(
                        imageVector = Icons.Filled.PhotoLibrary,
                        contentDescription = null,
                        tint = Color.White,
                        modifier = Modifier.size(10.dp),
                    )
                    Text(
                        text = photoCount.toString(),
                        color = Color.White,
                        fontSize = 9.5.sp,
                        fontWeight = FontWeight.Bold,
                    )
                }
            }
        }

        if (isSold) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .background(Color(0x88000000)),
                contentAlignment = Alignment.Center,
            ) {
                Surface(
                    color = KtRed,
                    shape = RoundedCornerShape(7.dp),
                ) {
                    Text(
                        text = "PRODATO",
                        color = Color.White,
                        fontSize = 10.5.sp,
                        fontWeight = FontWeight.ExtraBold,
                        modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.5.dp),
                    )
                }
            }
        }
    }
}

@Composable
fun FavoriteIconButton(
    isFavorite: Boolean,
    onClick: () -> Unit,
    elevated: Boolean = false,
) {
    val isDark = LocalIsDarkTheme.current
    Surface(
        onClick = onClick,
        shape = CircleShape,
        color = when {
            elevated && isDark -> Color(0xCC161B20)
            elevated -> Color(0xF0FFFFFF)
            else -> MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.65f)
        },
        border = if (elevated) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.6f)),
        shadowElevation = if (elevated) 2.dp else 0.dp,
        modifier = Modifier.size(30.dp),
    ) {
        Box(contentAlignment = Alignment.Center) {
            Icon(
                imageVector = if (isFavorite) Icons.Filled.Favorite else Icons.Outlined.FavoriteBorder,
                contentDescription = if (isFavorite) "Ukloni iz omiljenih" else "Dodaj u omiljene",
                tint = if (isFavorite) KtRed else if (isDark) Color(0xFFD1D5DB) else Color(0xFF64748B),
                modifier = Modifier.size(16.dp),
            )
        }
    }
}

@Composable
fun MiniPill(
    text: String,
    bg: Color,
    fg: Color,
    icon: ImageVector? = null,
) {
    Surface(
        color = bg,
        shape = RoundedCornerShape(6.dp),
    ) {
        Row(
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(2.dp),
            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
        ) {
            if (icon != null) {
                Icon(
                    imageVector = icon,
                    contentDescription = null,
                    tint = fg,
                    modifier = Modifier.size(11.dp),
                )
            }
            Text(
                text = text,
                color = fg,
                fontSize = 10.sp,
                fontWeight = FontWeight.Bold,
                maxLines = 1,
            )
        }
    }
}

@Composable
private fun conditionPillColors(condition: String): Pair<Color, Color> = when {
    condition.equals("Novo", ignoreCase = true) -> MaterialTheme.colorScheme.primaryContainer to MaterialTheme.colorScheme.onPrimaryContainer
    condition.equals("Kao novo", ignoreCase = true) -> KtSemanticColors.blueContainer() to KtSemanticColors.blueContent()
    condition.contains("Ošteć", ignoreCase = true) -> KtSemanticColors.redContainer() to KtSemanticColors.redContent()
    else -> MaterialTheme.colorScheme.surfaceVariant to MaterialTheme.colorScheme.onSurfaceVariant
}

@Composable
private fun batteryPillColors(bh: Int): Pair<Color, Color> = when {
    bh >= 85 -> MaterialTheme.colorScheme.primaryContainer to MaterialTheme.colorScheme.onPrimaryContainer
    bh >= 75 -> KtSemanticColors.amberContainer() to KtSemanticColors.amberContent()
    else -> KtSemanticColors.redContainer() to KtSemanticColors.redContent()
}

private fun intentLabel(listingType: String): String = when (listingType.lowercase()) {
    "buy" -> "Tražim"
    "trade" -> "Zamena"
    "service" -> "Servis"
    else -> ""
}

private fun formatCompactViews(views: Int): String = when {
    views >= 1000 -> String.format(Locale.US, "%.1fK", views / 1000.0).replace(".0K", "K")
    else -> views.toString()
}
