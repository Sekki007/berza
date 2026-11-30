package rs.kupitelefon.app.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.model.AdCard
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.AdListCard
import rs.kupitelefon.app.ui.components.EmptyState
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.components.FeedSkeletonList

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun FavoritesScreen(
    repository: KupiTelefonRepository,
    onAdClick: (Int) -> Unit,
    onBrowseClick: () -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    var items by remember { mutableStateOf<List<AdCard>>(emptyList()) }
    var isLoading by remember { mutableStateOf(true) }
    var isRefreshing by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    fun load(refresh: Boolean = false) {
        scope.launch {
            if (refresh) isRefreshing = true else isLoading = true
            error = null
            repository.getFavorites()
                .onSuccess { items = it }
                .onFailure { error = repository.parseError(it) }
            isLoading = false
            isRefreshing = false
        }
    }

    LaunchedEffect(Unit) { load() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Omiljeni oglasi", fontWeight = FontWeight.Bold) },
            )
        },
    ) { padding ->
        PullToRefreshBox(
            isRefreshing = isRefreshing,
            onRefresh = { load(refresh = true) },
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(MaterialTheme.colorScheme.background),
        ) {
            when {
                isLoading && items.isEmpty() -> FeedSkeletonList()
                error != null && items.isEmpty() -> ErrorState(message = error!!, onRetry = { load() })
                items.isEmpty() -> EmptyState(
                    title = "Još nemaš omiljene oglase",
                    subtitle = "Tapni na srce (♡) na bilo kom oglasu da ga sačuvaš ovde za kasnije.",
                    icon = Icons.Outlined.FavoriteBorder,
                    actionLabel = "Pregledaj oglase",
                    onAction = onBrowseClick,
                )
                else -> LazyColumn(
                    contentPadding = PaddingValues(12.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp),
                    modifier = Modifier.fillMaxSize(),
                ) {
                    items(items, key = { it.id }) { ad ->
                        AdListCard(
                            ad = ad,
                            isFavorite = true,
                            onClick = { onAdClick(ad.id) },
                            onToggleFavorite = {
                                scope.launch {
                                    repository.toggleFavorite(ad.id)
                                        .onSuccess { fav ->
                                            if (!fav) items = items.filterNot { it.id == ad.id }
                                        }
                                        .onFailure { onShowMessage(repository.parseError(it)) }
                                }
                            },
                        )
                    }
                }
            }
        }
    }
}
