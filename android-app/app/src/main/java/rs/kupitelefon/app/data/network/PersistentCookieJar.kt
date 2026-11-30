package rs.kupitelefon.app.data.network

import android.content.Context
import android.content.SharedPreferences
import okhttp3.Cookie
import okhttp3.CookieJar
import okhttp3.HttpUrl

/**
 * Persistent OkHttp CookieJar storing PHPSESSID and remember-me cookies
 * in SharedPreferences so users stay logged in across app restarts.
 */
class PersistentCookieJar(context: Context) : CookieJar {
    private val prefs: SharedPreferences =
        context.getSharedPreferences("kt_cookies_v1", Context.MODE_PRIVATE)
    private val cache = LinkedHashMap<String, Cookie>()

    init {
        loadFromPrefs()
    }

    @Synchronized
    private fun loadFromPrefs() {
        val now = System.currentTimeMillis()
        for ((key, raw) in prefs.all) {
            val encoded = raw as? String ?: continue
            val cookie = decode(encoded) ?: continue
            if (cookie.expiresAt > now) {
                cache[key] = cookie
            }
        }
    }

    @Synchronized
    override fun saveFromResponse(url: HttpUrl, cookies: List<Cookie>) {
        val editor = prefs.edit()
        val now = System.currentTimeMillis()
        for (cookie in cookies) {
            val key = cookieKey(cookie)
            if (cookie.expiresAt <= now) {
                cache.remove(key)
                editor.remove(key)
            } else {
                cache[key] = cookie
                editor.putString(key, encode(cookie))
            }
        }
        editor.apply()
    }

    @Synchronized
    override fun loadForRequest(url: HttpUrl): List<Cookie> {
        val now = System.currentTimeMillis()
        val valid = mutableListOf<Cookie>()
        val expiredKeys = mutableListOf<String>()
        for ((key, cookie) in cache) {
            if (cookie.expiresAt <= now) {
                expiredKeys.add(key)
            } else if (cookie.matches(url)) {
                valid.add(cookie)
            }
        }
        if (expiredKeys.isNotEmpty()) {
            val editor = prefs.edit()
            expiredKeys.forEach {
                cache.remove(it)
                editor.remove(it)
            }
            editor.apply()
        }
        return valid
    }

    @Synchronized
    fun clear() {
        cache.clear()
        prefs.edit().clear().apply()
    }

    private fun cookieKey(cookie: Cookie): String =
        "${cookie.domain}|${cookie.path}|${cookie.name}"

    private fun encode(c: Cookie): String {
        return listOf(
            c.name,
            c.value,
            c.expiresAt.toString(),
            c.domain,
            c.path,
            if (c.secure) "1" else "0",
            if (c.httpOnly) "1" else "0",
            if (c.hostOnly) "1" else "0",
        ).joinToString("\u001F")
    }

    private fun decode(raw: String): Cookie? {
        val parts = raw.split("\u001F")
        if (parts.size < 8) return null
        val expiresAt = parts[2].toLongOrNull() ?: return null
        return runCatching {
            val builder = Cookie.Builder()
                .name(parts[0])
                .value(parts[1])
                .expiresAt(expiresAt)
                .path(parts[4])
            if (parts[7] == "1") builder.hostOnlyDomain(parts[3]) else builder.domain(parts[3])
            if (parts[5] == "1") builder.secure()
            if (parts[6] == "1") builder.httpOnly()
            builder.build()
        }.getOrNull()
    }
}
