package rs.kupitelefon.app.ui.components

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.IntrinsicSize
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxHeight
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
import androidx.compose.material.icons.filled.Smartphone
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.HorizontalDivider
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
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import rs.kupitelefon.app.data.model.AdCard
import rs.kupitelefon.app.ui.theme.KtBlueVerified
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtGreenDark
import rs.kupitelefon.app.ui.theme.KtGreenSoft
import rs.kupitelefon.app.ui.theme.KtRed
import rs.kupitelefon.app.ui.theme.KtYellow
import rs.kupitelefon.app.ui.theme.KtYellowSoft
import rs.kupitelefon.app.ui.theme.KtYellowText

/**
 * Redizajnirana, čista i uravnotežena kartica oglasa za List prikaz:
 * - Puna fotografija sa leve strane od ivice do ivice (bez praznog belog prostora ispod slike)
 * - Jasna hijerarhija: naslov, istaknuta cena + dinarska vrednost, čipovi stanja/baterije/memorije
 * - Uredan donji red sa prodavcem (i verifikacijom) + gradom i vremenom u jednoj ravni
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
    Card(
        onClick = onClick,
        modifier = modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(
            width = if (ad.isTop) 1.5.dp else 1.dp,
            color = if (ad.isTop) KtYellow.copy(alpha = 0.85f) else MaterialTheme.colorScheme.outline,
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.5.dp),
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .height(IntrinsicSize.Min)
                .heightIn(min = 134.dp),
        ) {
            // Leva puna fotografija (edge-to-edge sa zaobljenim levim uglovima)
            AdThumbnail(
                imageUrl = ad.image,
                isTop = ad.isTop,
                isSold = ad.isSold,
                photoCount = ad.photoCount,
                intentBadge = intentLabel(ad.listingType),
                modifier = Modifier
                    .width(126.dp)
                    .fillMaxHeight(),
            )

            // Desni sadržaj kartice
            Column(
                modifier = Modifier
                    .weight(1f)
                    .fillMaxHeight()
                    .padding(start = 12.dp, end = 10.dp, top = 10.dp, bottom = 9.dp),
                verticalArrangement = Arrangement.spacedBy(5.dp),
            ) {
                // Red 1: Naslov + Srce
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.Top,
                ) {
                    Text(
                        text = ad.title,
                        style = MaterialTheme.typography.titleSmall.copy(
                            fontWeight = FontWeight.Bold,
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
                    FavoriteIconButton(
                        isFavorite = isFavorite,
                        onClick = onToggleFavorite,
                    )
                }

                // Red 2: Cena + RSD preračun
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(7.dp),
                ) {
                    if (ad.priceOpen) {
                        Surface(
                            color = KtYellowSoft,
                            shape = RoundedCornerShape(7.dp),
                            border = BorderStroke(1.dp, KtYellow.copy(alpha = 0.5f)),
                        ) {
                            Text(
                                text = ad.price.ifBlank { "Po dogovoru" },
                                color = KtYellowText,
                                fontSize = 12.5.sp,
                                fontWeight = FontWeight.ExtraBold,
                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp),
                            )
                        }
                    } else {
                        Text(
                            text = ad.price,
                            fontSize = 18.sp,
                            fontWeight = FontWeight.ExtraBold,
                            color = KtGreen,
                            maxLines = 1,
                        )
                        if (ad.priceNote.isNotBlank()) {
                            Text(
                                text = ad.priceNote,
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Medium,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                            )
                        }
                    }
                }

                // Red 3: Specifikacije (Stanje + Baterija BH + Memorija)
                val showStoragePill = ad.storage.isNotBlank() && !ad.title.contains(ad.storage, ignoreCase = true)
                if (ad.conditionState.isNotBlank() || (ad.batteryHealth != null && ad.type == "telefon") || showStoragePill) {
                    Row(
                        horizontalArrangement = Arrangement.spacedBy(5.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        if (ad.conditionState.isNotBlank()) {
                            val (bg, fg) = conditionPillColors(ad.conditionState)
                            MiniPill(text = ad.conditionState, bg = bg, fg = fg)
                        }
                        if (ad.batteryHealth != null && ad.type == "telefon") {
                            val (bhBg, bhFg) = batteryPillColors(ad.batteryHealth)
                            MiniPill(
                                text = "BH ${ad.batteryHealth}%",
                                bg = bhBg,
                                fg = bhFg,
                                icon = Icons.Filled.BatteryChargingFull,
                            )
                        }
                        if (showStoragePill) {
                            MiniPill(
                                text = ad.storage,
                                bg = MaterialTheme.colorScheme.surfaceVariant,
                                fg = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    }
                }

                Spacer(modifier = Modifier.weight(1f))

                // Red 4: Linija + Prodavac / Lokacija / Vreme
                HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.55f))
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(top = 2.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    // Prodavac (levo)
                    if (showSeller && ad.sellerName.isNotBlank()) {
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
                                fontSize = 11.5.sp,
                                fontWeight = FontWeight.SemiBold,
                                color = MaterialTheme.colorScheme.onSurface,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                            )
                            if (ad.sellerVerified) {
                                Icon(
                                    imageVector = Icons.Filled.Verified,
                                    contentDescription = "Verifikovan prodavac",
                                    tint = KtBlueVerified,
                                    modifier = Modifier.size(13.dp),
                                )
                            }
                        }
                    }

                    // Grad · Vreme (desno)
                    val locTime = listOf(ad.location, ad.relative).filter { it.isNotBlank() }.joinToString(" · ")
                    if (locTime.isNotBlank()) {
                        Spacer(Modifier.width(6.dp))
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(2.dp),
                        ) {
                            if (ad.location.isNotBlank()) {
                                Icon(
                                    imageVector = Icons.Filled.LocationOn,
                                    contentDescription = null,
                                    tint = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.75f),
                                    modifier = Modifier.size(12.dp),
                                )
                            }
                            Text(
                                text = locTime,
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                            )
                        }
                    }
                }
            }
        }
    }
}

/**
 * Moderna 2-kolonska galerijska kartica za Grid prikaz oglasa.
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
    Card(
        onClick = onClick,
        modifier = modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(
            width = if (ad.isTop) 1.5.dp else 1.dp,
            color = if (ad.isTop) KtYellow.copy(alpha = 0.85f) else MaterialTheme.colorScheme.outline,
        ),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.5.dp),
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
                if (ad.conditionState.isNotBlank() || (ad.batteryHealth != null && ad.type == "telefon")) {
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
                    fontWeight = FontWeight.Bold,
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
                        color = if (ad.priceOpen) KtYellowText else KtGreen,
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
                                tint = KtBlueVerified,
                                modifier = Modifier.size(12.dp),
                            )
                        }
                    }
                }

                HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))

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
                                tint = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.7f),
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
            // Suptilni donji gradijent da bedževi na slici uvek budu čitljivi
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(38.dp)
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
                modifier = Modifier.size(36.dp),
            )
        }

        // Gornji levi bedž (TOP ili namera Tražim/Zamena)
        if (isTop || intentBadge.isNotBlank()) {
            Row(
                modifier = Modifier
                    .align(Alignment.TopStart)
                    .padding(6.dp),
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
                            fontSize = 9.5.sp,
                            fontWeight = FontWeight.ExtraBold,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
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
                            fontSize = 9.sp,
                            fontWeight = FontWeight.ExtraBold,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                        )
                    }
                }
            }
        }

        // Broj fotografija
        if (photoCount > 1) {
            Surface(
                color = Color(0xBD0F172A),
                shape = RoundedCornerShape(99.dp),
                modifier = Modifier
                    .align(Alignment.BottomEnd)
                    .padding(6.dp),
            ) {
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(3.dp),
                    modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.5.dp),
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
                        fontSize = 10.sp,
                        fontWeight = FontWeight.Bold,
                    )
                }
            }
        }

        // PRODATO overlay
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
                        fontSize = 11.sp,
                        fontWeight = FontWeight.ExtraBold,
                        modifier = Modifier.padding(horizontal = 9.dp, vertical = 3.dp),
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
    Surface(
        onClick = onClick,
        shape = CircleShape,
        color = if (elevated) Color(0xF0FFFFFF) else MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.65f),
        border = if (elevated) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.6f)),
        shadowElevation = if (elevated) 2.dp else 0.dp,
        modifier = Modifier.size(30.dp),
    ) {
        Box(contentAlignment = Alignment.Center) {
            Icon(
                imageVector = if (isFavorite) Icons.Filled.Favorite else Icons.Outlined.FavoriteBorder,
                contentDescription = if (isFavorite) "Ukloni iz omiljenih" else "Dodaj u omiljene",
                tint = if (isFavorite) KtRed else Color(0xFF64748B),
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
    icon: androidx.compose.ui.graphics.vector.ImageVector? = null,
) {
    Surface(
        color = bg,
        shape = RoundedCornerShape(6.dp),
    ) {
        Row(
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(2.dp),
            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.5.dp),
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
                fontSize = 10.5.sp,
                fontWeight = FontWeight.Bold,
                maxLines = 1,
            )
        }
    }
}

@Composable
private fun conditionPillColors(condition: String): Pair<Color, Color> = when {
    condition.equals("Novo", ignoreCase = true) -> KtGreenSoft to KtGreenDark
    condition.equals("Kao novo", ignoreCase = true) -> Color(0xFFE0F2FE) to Color(0xFF0369A1)
    condition.contains("Ošteć", ignoreCase = true) -> Color(0xFFFEE2E2) to Color(0xFFB91C1C)
    else -> MaterialTheme.colorScheme.surfaceVariant to MaterialTheme.colorScheme.onSurfaceVariant
}

private fun batteryPillColors(bh: Int): Pair<Color, Color> = when {
    bh >= 85 -> KtGreenSoft to KtGreenDark
    bh >= 75 -> Color(0xFFFEF3C7) to Color(0xFFB45309)
    else -> Color(0xFFFEE2E2) to Color(0xFFB91C1C)
}

private fun intentLabel(listingType: String): String = when (listingType.lowercase()) {
    "buy" -> "Tražim"
    "trade" -> "Zamena"
    "service" -> "Servis"
    else -> ""
}
