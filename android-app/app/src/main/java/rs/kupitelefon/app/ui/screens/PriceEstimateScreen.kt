package rs.kupitelefon.app.ui.screens

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Calculate
import androidx.compose.material.icons.filled.Check
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Smartphone
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableDoubleStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.CatalogDefaults
import rs.kupitelefon.app.data.model.KeyLabelOption
import rs.kupitelefon.app.data.model.PriceEstimateAdjustment
import rs.kupitelefon.app.data.model.PriceEstimateModelOption
import rs.kupitelefon.app.data.model.PriceEstimateResultResponse
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.AdListCard
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtGreenDark
import rs.kupitelefon.app.ui.theme.KtGreenSoft
import rs.kupitelefon.app.ui.theme.KtYellowSoft
import rs.kupitelefon.app.ui.theme.KtYellowText
import java.text.NumberFormat
import java.util.Locale
import kotlin.math.roundToInt

@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun PriceEstimateScreen(
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onAdClick: (Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()

    var models by remember { mutableStateOf<List<PriceEstimateModelOption>>(emptyList()) }
    var conditions by remember { mutableStateOf<List<KeyLabelOption>>(emptyList()) }
    var batteryBands by remember { mutableStateOf<List<KeyLabelOption>>(emptyList()) }
    var adjustments by remember { mutableStateOf<List<PriceEstimateAdjustment>>(emptyList()) }
    var eurRsdRate by remember { mutableDoubleStateOf(117.0) }

    var isBootstrapping by remember { mutableStateOf(true) }
    var bootstrapError by remember { mutableStateOf<String?>(null) }

    var modelQuery by remember { mutableStateOf("") }
    var selectedModel by remember { mutableStateOf<PriceEstimateModelOption?>(null) }
    var showDropdown by remember { mutableStateOf(false) }
    var selectedStorage by remember { mutableStateOf("") }
    var selectedCondition by remember { mutableStateOf("like") }
    var selectedBattery by remember { mutableStateOf("unknown") }
    var selectedAdj by remember { mutableStateOf<Set<String>>(emptySet()) }

    var isCalculating by remember { mutableStateOf(false) }
    var result by remember { mutableStateOf<PriceEstimateResultResponse?>(null) }

    fun loadBootstrap() {
        scope.launch {
            isBootstrapping = true
            bootstrapError = null
            repository.getPriceEstimateBootstrap()
                .onSuccess { res ->
                    models = res.models
                    conditions = res.conditions
                    batteryBands = res.batteryBands
                    adjustments = res.adjustments
                    if (res.eurRsdRate > 50.0) eurRsdRate = res.eurRsdRate
                }
                .onFailure {
                    bootstrapError = "Procena cene zahteva ažuriran server (git pull na VPS-u)."
                }
            isBootstrapping = false
        }
    }

    LaunchedEffect(Unit) { loadBootstrap() }

    val matchingModels = remember(modelQuery, models) {
        val q = CatalogDefaults.foldLatin(modelQuery)
        if (q.isBlank()) models.take(8)
        else models.filter { CatalogDefaults.foldLatin(it.label).contains(q) }.take(8)
    }

    Scaffold(
        topBar = {
            Column {
                TopAppBar(
                    title = {
                        Column {
                            Text("Procena cene telefona", fontWeight = FontWeight.ExtraBold, fontSize = 18.sp)
                            Text(
                                text = "Na osnovu realnih oglasa sa KupiTelefon.rs",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    },
                    navigationIcon = {
                        IconButton(onClick = onBack) {
                            Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface),
                )
                HorizontalDivider(color = MaterialTheme.colorScheme.outline)
            }
        },
    ) { padding ->
        when {
            isBootstrapping -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = KtGreen)
            }
            bootstrapError != null -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                ErrorState(message = bootstrapError!!, onRetry = ::loadBootstrap)
            }
            else -> Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .background(MaterialTheme.colorScheme.background)
                    .verticalScroll(rememberScrollState())
                    .padding(14.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
            ) {
                // Kartica forme za procenu
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column(
                        modifier = Modifier.padding(14.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp),
                    ) {
                        Text("1. Izaberi model telefona", fontWeight = FontWeight.ExtraBold, fontSize = 14.5.sp)

                        if (selectedModel != null) {
                            Surface(
                                shape = RoundedCornerShape(12.dp),
                                color = KtGreenSoft,
                                border = BorderStroke(1.5.dp, KtGreen),
                                modifier = Modifier.fillMaxWidth(),
                            ) {
                                Row(
                                    modifier = Modifier.padding(horizontal = 12.dp, vertical = 10.dp),
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                ) {
                                    Row(
                                        verticalAlignment = Alignment.CenterVertically,
                                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                                        modifier = Modifier.weight(1f),
                                    ) {
                                        Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = KtGreen)
                                        Column {
                                            Text(selectedModel!!.label, fontWeight = FontWeight.ExtraBold, color = KtGreenDark)
                                            Text("${selectedModel!!.count} uporedivih oglasa u bazi", fontSize = 11.5.sp, color = KtGreenDark.copy(alpha = 0.8f))
                                        }
                                    }
                                    TextButton(onClick = {
                                        selectedModel = null
                                        result = null
                                        showDropdown = true
                                    }) {
                                        Text("Promeni", fontWeight = FontWeight.Bold, color = KtGreenDark)
                                    }
                                }
                            }
                        } else {
                            OutlinedTextField(
                                value = modelQuery,
                                onValueChange = {
                                    modelQuery = it
                                    showDropdown = true
                                },
                                placeholder = { Text("npr. iPhone 15 Pro, Galaxy S24…") },
                                leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null, tint = KtGreen) },
                                trailingIcon = {
                                    if (modelQuery.isNotEmpty()) {
                                        IconButton(onClick = { modelQuery = ""; showDropdown = true }) {
                                            Icon(Icons.Filled.Close, contentDescription = "Obriši", modifier = Modifier.size(18.dp))
                                        }
                                    }
                                },
                                singleLine = true,
                                shape = RoundedCornerShape(12.dp),
                                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                                modifier = Modifier.fillMaxWidth(),
                            )
                            AnimatedVisibility(visible = showDropdown && matchingModels.isNotEmpty()) {
                                Card(
                                    shape = RoundedCornerShape(12.dp),
                                    border = BorderStroke(1.dp, KtGreen.copy(alpha = 0.4f)),
                                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                                ) {
                                    Column {
                                        matchingModels.forEachIndexed { idx, opt ->
                                            Row(
                                                modifier = Modifier
                                                    .fillMaxWidth()
                                                    .clickable {
                                                        selectedModel = opt
                                                        modelQuery = opt.label
                                                        selectedStorage = opt.storages.firstOrNull().orEmpty()
                                                        showDropdown = false
                                                        result = null
                                                    }
                                                    .padding(horizontal = 12.dp, vertical = 10.dp),
                                                verticalAlignment = Alignment.CenterVertically,
                                                horizontalArrangement = Arrangement.spacedBy(10.dp),
                                            ) {
                                                Icon(Icons.Filled.Smartphone, contentDescription = null, tint = KtGreen, modifier = Modifier.size(18.dp))
                                                Text(opt.label, fontWeight = FontWeight.SemiBold, modifier = Modifier.weight(1f), maxLines = 1, overflow = TextOverflow.Ellipsis)
                                                Text("${opt.count} oglasa", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                            }
                                            if (idx < matchingModels.lastIndex) {
                                                HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        if (selectedModel != null && selectedModel!!.storages.isNotEmpty()) {
                            Text("2. Memorija", fontWeight = FontWeight.Bold, fontSize = 13.5.sp)
                            FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                selectedModel!!.storages.forEach { st ->
                                    EstPill(
                                        label = st,
                                        selected = selectedStorage == st,
                                        onClick = { selectedStorage = st },
                                    )
                                }
                            }
                        }

                        if (conditions.isNotEmpty()) {
                            Text("3. Stanje uređaja", fontWeight = FontWeight.Bold, fontSize = 13.5.sp)
                            FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                conditions.forEach { c ->
                                    EstPill(
                                        label = c.label,
                                        selected = selectedCondition == c.key,
                                        onClick = { selectedCondition = c.key },
                                    )
                                }
                            }
                        }

                        if (batteryBands.isNotEmpty()) {
                            Text("4. Zdravlje baterije (BH)", fontWeight = FontWeight.Bold, fontSize = 13.5.sp)
                            FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                batteryBands.forEach { b ->
                                    EstPill(
                                        label = b.label,
                                        selected = selectedBattery == b.key,
                                        onClick = { selectedBattery = b.key },
                                    )
                                }
                            }
                        }

                        if (adjustments.isNotEmpty()) {
                            Text("5. Dodaci i eventualne mane", fontWeight = FontWeight.Bold, fontSize = 13.5.sp)
                            FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                adjustments.forEach { a ->
                                    val on = a.key in selectedAdj
                                    val suffix = if (a.pct != 0) " (${if (a.pct > 0) "+" else ""}${a.pct}%)" else ""
                                    EstPill(
                                        label = "${a.label}$suffix",
                                        selected = on,
                                        showCheck = true,
                                        onClick = {
                                            selectedAdj = if (on) selectedAdj - a.key else selectedAdj + a.key
                                        },
                                    )
                                }
                            }
                        }

                        Button(
                            onClick = {
                                val m = selectedModel
                                if (m == null) {
                                    onShowMessage("Prvo izaberi model telefona iz liste.")
                                    return@Button
                                }
                                scope.launch {
                                    isCalculating = true
                                    repository.calculatePriceEstimate(
                                        modelId = m.id,
                                        storage = selectedStorage,
                                        condition = selectedCondition,
                                        battery = selectedBattery,
                                        adjustments = selectedAdj.toList(),
                                    ).onSuccess { res ->
                                        result = res
                                        if (!res.ok && !res.message.isNullOrBlank()) {
                                            onShowMessage(res.message)
                                        }
                                    }.onFailure {
                                        onShowMessage(repository.parseError(it))
                                    }
                                    isCalculating = false
                                }
                            },
                            enabled = !isCalculating && selectedModel != null,
                            colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.fillMaxWidth().height(50.dp),
                        ) {
                            if (isCalculating) {
                                CircularProgressIndicator(modifier = Modifier.size(20.dp), color = Color.White, strokeWidth = 2.dp)
                                Spacer(Modifier.width(8.dp))
                                Text("Računam…", fontWeight = FontWeight.Bold)
                            } else {
                                Icon(Icons.Filled.Calculate, contentDescription = null, modifier = Modifier.size(20.dp))
                                Spacer(Modifier.width(8.dp))
                                Text("Izračunaj procenu", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp)
                            }
                        }
                    }
                }

                // Rezultat procene
                val res = result
                if (res != null && res.ok) {
                    val nf = remember { NumberFormat.getNumberInstance(Locale("sr", "RS")) }
                    val rsdApprox = (res.value * (if (res.eurRsdRate > 50.0) res.eurRsdRate else eurRsdRate)).roundToInt()

                    Card(
                        shape = RoundedCornerShape(18.dp),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                        border = BorderStroke(1.5.dp, KtGreen),
                    ) {
                        Column {
                            Box(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .background(Brush.horizontalGradient(listOf(Color(0xFF144D27), KtGreen)))
                                    .padding(16.dp),
                            ) {
                                Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                    Text(
                                        text = "PROCENJENA TRŽIŠNA VREDNOST",
                                        fontSize = 10.5.sp,
                                        fontWeight = FontWeight.Bold,
                                        letterSpacing = 0.7.sp,
                                        color = Color.White.copy(alpha = 0.85f),
                                    )
                                    Text(
                                        text = "${nf.format(res.value)} €",
                                        fontSize = 34.sp,
                                        fontWeight = FontWeight.ExtraBold,
                                        color = Color.White,
                                    )
                                    Text(
                                        text = "≈ ${nf.format(rsdApprox)} din · ${res.modelLabel} ${res.storage}".trim(),
                                        fontSize = 12.5.sp,
                                        color = Color.White.copy(alpha = 0.9f),
                                    )
                                }
                            }

                            Column(
                                modifier = Modifier.padding(14.dp),
                                verticalArrangement = Arrangement.spacedBy(10.dp),
                            ) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                                ) {
                                    Surface(
                                        shape = RoundedCornerShape(10.dp),
                                        color = KtGreenSoft,
                                        modifier = Modifier.weight(1f),
                                    ) {
                                        Column(modifier = Modifier.padding(10.dp)) {
                                            Text("Realni raspon", fontSize = 11.sp, color = KtGreenDark)
                                            Text("${nf.format(res.low)} – ${nf.format(res.high)} €", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = KtGreenDark)
                                        }
                                    }
                                    Surface(
                                        shape = RoundedCornerShape(10.dp),
                                        color = KtYellowSoft,
                                        modifier = Modifier.weight(1f),
                                    ) {
                                        Column(modifier = Modifier.padding(10.dp)) {
                                            Text("Za brzu prodaju", fontSize = 11.sp, color = KtYellowText)
                                            Text("${nf.format(res.quickSale)} €", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = KtYellowText)
                                        }
                                    }
                                }

                                Text(
                                    text = "Pouzdanost procene: ${res.confidence} (na osnovu ${res.count} aktivnih oglasa)",
                                    fontSize = 12.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )

                                if (res.lines.isNotEmpty()) {
                                    HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                                    res.lines.forEach { ln ->
                                        Row(
                                            modifier = Modifier.fillMaxWidth(),
                                            horizontalArrangement = Arrangement.SpaceBetween,
                                        ) {
                                            Text(ln.label, fontSize = 12.5.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.weight(1f))
                                            Text(ln.value, fontSize = 12.5.sp, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onSurface)
                                        }
                                    }
                                }
                            }
                        }
                    }

                    if (res.similar.isNotEmpty()) {
                        Text("Slični aktivni oglasi na KupiTelefon", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp)
                        res.similar.forEach { sim ->
                            AdListCard(
                                ad = sim,
                                isFavorite = sim.favorite,
                                onClick = { onAdClick(sim.id) },
                                onToggleFavorite = {},
                            )
                        }
                    }
                }
                Spacer(Modifier.height(16.dp))
            }
        }
    }
}

@Composable
private fun EstPill(
    label: String,
    selected: Boolean,
    showCheck: Boolean = false,
    onClick: () -> Unit,
) {
    Surface(
        shape = RoundedCornerShape(10.dp),
        color = if (selected) KtGreen else MaterialTheme.colorScheme.surface,
        border = BorderStroke(1.dp, if (selected) KtGreen else MaterialTheme.colorScheme.outline),
        modifier = Modifier.clickable(onClick = onClick),
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 11.dp, vertical = 7.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(4.dp),
        ) {
            if (selected && showCheck) {
                Icon(Icons.Filled.Check, contentDescription = null, tint = Color.White, modifier = Modifier.size(13.dp))
            }
            Text(
                text = label,
                fontSize = 12.5.sp,
                fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
                color = if (selected) Color.White else MaterialTheme.colorScheme.onSurface,
            )
        }
    }
}
