package rs.kupitelefon.app

import android.app.Application
import coil.ImageLoader
import coil.ImageLoaderFactory
import coil.disk.DiskCache
import coil.memory.MemoryCache
import rs.kupitelefon.app.data.network.ApiClient
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.push.KupiTelefonMessagingService

class KupiTelefonApp : Application(), ImageLoaderFactory {

    lateinit var apiClient: ApiClient
        private set

    lateinit var repository: KupiTelefonRepository
        private set

    override fun onCreate() {
        super.onCreate()
        apiClient = ApiClient(this)
        repository = KupiTelefonRepository(this, apiClient)
        KupiTelefonMessagingService.createChannels(this)
    }

    override fun newImageLoader(): ImageLoader {
        return ImageLoader.Builder(this)
            .okHttpClient(apiClient.okHttpClient)
            .memoryCache {
                MemoryCache.Builder(this)
                    .maxSizePercent(0.25)
                    .build()
            }
            .diskCache {
                DiskCache.Builder()
                    .directory(cacheDir.resolve("coil_images"))
                    .maxSizeBytes(120L * 1024 * 1024)
                    .build()
            }
            .crossfade(true)
            .build()
    }
}
