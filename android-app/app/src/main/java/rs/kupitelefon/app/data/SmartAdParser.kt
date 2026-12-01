package rs.kupitelefon.app.data

import rs.kupitelefon.app.data.model.CatalogModel

data class SmartParsedAd(
    val catalogMatch: CatalogModel? = null,
    val brand: String = "",
    val model: String = "",
    val storage: String = "",
    val ram: String = "",
    val batteryHealth: Int? = null,
    val condition: String = "",
    val price: String = "",
    val currency: String = "eur",
    val priceOpen: Boolean = false,
    val location: String = "",
    val color: String = "",
    val simStatus: String = "",
    val hasWarranty: Boolean = false,
    val warrantyMonths: String = "",
    val accessories: Set<String> = emptySet(),
    val extraNotes: List<String> = emptyList(),
) {
    val hasAnyResult: Boolean
        get() = model.isNotBlank() || brand.isNotBlank() || storage.isNotBlank() ||
            price.isNotBlank() || priceOpen || batteryHealth != null || condition.isNotBlank()
}

/**
 * Pametni parser za unos oglasa u jednoj liniji na srpskom jeziku.
 * Primeri:
 *  - "iPhone 15 Pro Max 256GB BH 92% 850e"
 *  - "Xiaomi 18 Pro Max 512gb novo 1300€ fiskalni garancija 2 god fiksno"
 *  - "s24 ultra 12/512 kao novo 900 eur beograd kutija"
 *  - "galaxy a55 128gb 28000 din novi pazar"
 */
object SmartAdParser {

    private val colorDictionary = listOf(
        "natural titanium" to "Natural Titanium",
        "desert titanium" to "Desert Titanium",
        "black titanium" to "Black Titanium",
        "white titanium" to "White Titanium",
        "blue titanium" to "Blue Titanium",
        "titanium black" to "Titanium Black",
        "titanium gray" to "Titanium Gray",
        "phantom black" to "Phantom Black",
        "deep purple" to "Deep Purple",
        "space black" to "Space Black",
        "midnight" to "Midnight",
        "starlight" to "Starlight",
        "graphite" to "Graphite",
        "obsidian" to "Obsidian",
        "crna" to "Crna",
        "crni" to "Crna",
        "black" to "Black",
        "bela" to "Bela",
        "beli" to "Bela",
        "white" to "White",
        "plava" to "Plava",
        "plavi" to "Plava",
        "blue" to "Blue",
        "zelena" to "Zelena",
        "zeleni" to "Zelena",
        "green" to "Green",
        "siva" to "Siva",
        "sivi" to "Siva",
        "silver" to "Silver",
        "srebrna" to "Srebrna",
        "zlatna" to "Zlatna",
        "gold" to "Gold",
        "ljubicasta" to "Ljubičasta",
        "purple" to "Purple",
        "roze" to "Roze",
        "pink" to "Pink",
        "crvena" to "Crvena",
    )

    fun parse(
        rawInput: String,
        modelPool: List<CatalogModel>,
        brands: List<String>,
        cities: List<String>,
    ): SmartParsedAd {
        val raw = rawInput.trim()
        if (raw.length < 2) return SmartParsedAd()

        var working = raw
        val foldedOriginal = CatalogDefaults.foldLatin(raw)

        // 1. Cena i valuta
        var price = ""
        var currency = "eur"
        var priceOpen = false

        if (Regex("\\b(po\\s+dogovoru|dogovor)\\b").containsMatchIn(foldedOriginal)) {
            priceOpen = true
            working = working.replace(Regex("(?i)\\b(po\\s+dogovoru|dogovor)\\b"), " ")
        } else {
            // Prvo dinari (npr. 45000 din, 45.000 rsd)
            val rsdRegex = Regex("(?i)\\b(\\d{1,3}(?:[.,]\\d{3})+|\\d{4,7})\\s*(din|rsd)\\b")
            val eurRegex = Regex("(?i)\\b(\\d{1,3}(?:[.,]\\d{3})+|\\d{2,5})\\s*(?:€|(?:eur|evra|evro|e)\\b)")
            val rsdMatch = rsdRegex.find(working)
            val eurMatch = eurRegex.find(working)

            when {
                rsdMatch != null -> {
                    price = rsdMatch.groupValues[1].filter(Char::isDigit)
                    currency = "rsd"
                    working = working.replaceRange(rsdMatch.range, " ")
                }
                eurMatch != null -> {
                    price = eurMatch.groupValues[1].filter(Char::isDigit)
                    currency = "eur"
                    working = working.replaceRange(eurMatch.range, " ")
                }
            }
        }

        // 2. Baterija (BH %)
        var batteryHealth: Int? = null
        val bhExplicit = Regex("(?i)\\b(?:bh|baterija|bat)\\s*[:\\-]?\\s*(\\d{2,3})(?:\\s*%|\\b)").find(working)
        if (bhExplicit != null) {
            val pct = bhExplicit.groupValues[1].toIntOrNull()
            if (pct != null && pct in 50..100) {
                batteryHealth = pct
                working = working.replaceRange(bhExplicit.range, " ")
            }
        } else {
            val pctOnly = Regex("\\b(100|[5-9]\\d)\\s*%").find(working)
            if (pctOnly != null) {
                val pct = pctOnly.groupValues[1].toIntOrNull()
                if (pct != null && pct in 50..100) {
                    batteryHealth = pct
                    working = working.replaceRange(pctOnly.range, " ")
                }
            }
        }

        // 3. RAM / Memorija (npr. 12/256, 8/128GB, 256GB, 1TB)
        var ram = ""
        var storage = ""

        val slashMem = Regex("(?i)\\b(4|6|8|12|16|24)\\s*/\\s*(64|128|256|512|1024|1|2)\\s*(gb|tb)?\\b").find(working)
        if (slashMem != null) {
            ram = "${slashMem.groupValues[1]}GB"
            val stNum = slashMem.groupValues[2]
            storage = when (stNum) {
                "1", "2" -> "${stNum}TB"
                "1024" -> "1TB"
                else -> "${stNum}GB"
            }
            working = working.replaceRange(slashMem.range, " ")
        } else {
            val memMatches = Regex("(?i)\\b(4|6|8|12|16|32|64|128|256|512|1|2)\\s*(gb|tb)\\b").findAll(working).toList()
            for (m in memMatches) {
                val num = m.groupValues[1].toIntOrNull() ?: continue
                val unit = m.groupValues[2].uppercase()
                if (unit == "TB" || num >= 32) {
                    if (storage.isBlank()) storage = "$num$unit"
                } else if (num in listOf(4, 6, 8, 12, 16)) {
                    if (ram.isBlank()) ram = "${num}GB"
                }
            }
            working = working.replace(Regex("(?i)\\b(4|6|8|12|16|32|64|128|256|512|1|2)\\s*(gb|tb)\\b"), " ")
        }

        // 4. Garancija (npr. "garancija 2 god", "gar 12m", "garancija 24 meseca")
        var hasWarranty = false
        var warrantyMonths = ""
        val warYears = Regex("(?i)\\b(?:garancija|gar\\.?)[\\s:]*([1-5])\\s*(?:god\\w*|g)\\b").find(working)
        val warMonths = Regex("(?i)\\b(?:garancija|gar\\.?)[\\s:]*(\\d{1,2})\\s*(?:mes\\w*|m)\\b").find(working)
        when {
            warYears != null -> {
                hasWarranty = true
                val y = warYears.groupValues[1].toIntOrNull() ?: 1
                warrantyMonths = (y * 12).toString()
                working = working.replaceRange(warYears.range, " ")
            }
            warMonths != null -> {
                hasWarranty = true
                warrantyMonths = warMonths.groupValues[1]
                working = working.replaceRange(warMonths.range, " ")
            }
            Regex("\\b(garancija|garanciju)\\b").containsMatchIn(foldedOriginal) -> {
                hasWarranty = true
                working = working.replace(Regex("(?i)\\bgarancij\\w*\\b"), " ")
            }
        }

        // 5. Stanje
        var condition = ""
        when {
            Regex("\\b(kao\\s+novo|mint|10/10|bez\\s+tragova)\\b").containsMatchIn(foldedOriginal) -> {
                condition = "Kao novo"
                working = working.replace(Regex("(?i)\\b(kao\\s+novo|mint|10/10|bez\\s+tragova)\\b"), " ")
            }
            Regex("\\b(ostecen\\w*|za\\s+delove|pukl\\w*|slomljen\\w*|neisprav\\w*)\\b").containsMatchIn(foldedOriginal) -> {
                condition = "Oštećeno/Za delove"
                working = working.replace(Regex("(?i)\\b(za\\s+delove)\\b"), " ")
            }
            Regex("\\b(novo|neotpakovan\\w*|vakuum|vakum|fabrick\\w*)\\b").containsMatchIn(foldedOriginal) -> {
                condition = "Novo"
                working = working.replace(Regex("(?i)\\b(novo|neotpakovan\\w*|vakuum|vakum|fabrick\\w*)\\b"), " ")
            }
            Regex("\\b(polovn\\w*|koriscen\\w*)\\b").containsMatchIn(foldedOriginal) -> {
                condition = "Polovno"
                working = working.replace(Regex("(?i)\\b(polovn\\w*|koriscen\\w*)\\b"), " ")
            }
        }

        // 6. SIM status
        var simStatus = ""
        if (Regex("\\b(sim\\s*free|otkljucan)\\b").containsMatchIn(foldedOriginal)) {
            simStatus = "SIM Free"
            working = working.replace(Regex("(?i)\\b(sim\\s*free|otkljucan\\w*)\\b"), " ")
        } else if (Regex("\\b(dual\\s*sim|esim)\\b").containsMatchIn(foldedOriginal)) {
            simStatus = "Dual SIM/eSIM"
            working = working.replace(Regex("(?i)\\b(dual\\s*sim|esim)\\b"), " ")
        }

        // 7. Prateća oprema + dodatne beleške za opis
        val accessories = linkedSetOf<String>()
        val extraNotes = mutableListOf<String>()
        if (Regex("\\bkutij\\w*\\b").containsMatchIn(foldedOriginal)) {
            accessories.add("box")
            working = working.replace(Regex("(?i)\\bkutij\\w*\\b"), " ")
        }
        if (Regex("\\bpunjac\\w*\\b").containsMatchIn(foldedOriginal)) {
            accessories.add("charger")
            working = working.replace(Regex("(?i)\\bpunja[cč]\\w*\\b"), " ")
        }
        if (Regex("\\bkabl\\w*\\b").containsMatchIn(foldedOriginal)) {
            accessories.add("cable")
            working = working.replace(Regex("(?i)\\bkabl\\w*\\b"), " ")
        }
        if (Regex("\\bstakl\\w*\\b").containsMatchIn(foldedOriginal)) {
            accessories.add("glass")
            working = working.replace(Regex("(?i)\\bzastitn\\w*\\s+stakl\\w*|\\bstakl\\w*\\b"), " ")
        }
        if (Regex("\\b(maska|maskicu|futrol\\w*)\\b").containsMatchIn(foldedOriginal)) {
            accessories.add("case")
            working = working.replace(Regex("(?i)\\b(maska|maskic\\w*|futrol\\w*)\\b"), " ")
        }

        if (Regex("\\b(neotpakovan\\w*|vakuum|vakum)\\b").containsMatchIn(foldedOriginal)) {
            extraNotes.add("Novo neotpakovano (vakuum pakovanje)")
        }
        if (Regex("\\bfiskaln\\w*|racun\\w*\\b").containsMatchIn(foldedOriginal)) {
            extraNotes.add("Fiskalni račun")
            working = working.replace(Regex("(?i)\\bfiskaln\\w*|ra[cč]un\\w*\\b"), " ")
        }
        if (Regex("\\bfiksn\\w*|fix\\w*\\b").containsMatchIn(foldedOriginal)) {
            extraNotes.add("Cena je fiksna")
            working = working.replace(Regex("(?i)\\bfiksn\\w*|fix\\w*\\b"), " ")
        }
        if (Regex("\\bbez\\s+ogrebotin\\w*\\b").containsMatchIn(foldedOriginal)) {
            extraNotes.add("Bez ogrebotina")
            working = working.replace(Regex("(?i)\\bbez\\s+ogrebotin\\w*\\b"), " ")
        }

        // 8. Grad (duži nazivi gradova prvo, npr. "Novi Pazar" pre "Novi")
        var location = ""
        val workingFoldedForCity = CatalogDefaults.foldLatin(working)
        val sortedCities = cities.sortedByDescending { it.length }
        for (city in sortedCities) {
            val cFold = CatalogDefaults.foldLatin(city)
            if (cFold.length >= 3 && Regex("\\b${Regex.escape(cFold)}\\b").containsMatchIn(workingFoldedForCity)) {
                location = city
                // Ukloni grad iz working teksta za čistiji model
                val pattern = cFold
                    .replace("c", "[cčć]")
                    .replace("s", "[sš]")
                    .replace("z", "[zž]")
                    .replace("dj", "(?:dj|đ)")
                working = working.replace(Regex("(?i)\\b$pattern\\b"), " ")
                break
            }
        }

        // 9. Boja
        var color = ""
        val workFoldColor = CatalogDefaults.foldLatin(working)
        for ((needle, label) in colorDictionary) {
            if (Regex("\\b${Regex.escape(needle)}\\b").containsMatchIn(workFoldColor)) {
                color = label
                val colorPattern = Regex.escape(needle)
                    .replace("c", "\\E[cčć]\\Q")
                    .replace("s", "\\E[sš]\\Q")
                    .replace("z", "\\E[zž]\\Q")
                working = working.replace(Regex("(?i)\\b$colorPattern\\b"), " ")
                break
            }
        }

        // 10. Ako cena još nije nađena a na kraju stoji go broj (npr. "iPhone 15 Pro 256GB 750")
        if (price.isBlank() && !priceOpen) {
            val trailingNum = Regex("\\s+(\\d{2,5})\\s*$").find(working)
            if (trailingNum != null) {
                val n = trailingNum.groupValues[1].toIntOrNull()
                if (n != null && n >= 40) {
                    price = n.toString()
                    currency = if (n >= 5000) "rsd" else "eur"
                    working = working.removeRange(trailingNum.range)
                }
            }
        }

        // 11. Očisti ostatak teksta i prepoznaj Brend + Model (uz katalog match!)
        val cleanedModelText = working
            .replace(Regex("[,;\\-–|]+"), " ")
            .replace(Regex("(?i)\\b(sa|i|uz|u|za|boja|memorija|ram|telefon)\\b"), " ")
            .replace(Regex("\\s+"), " ")
            .trim()

        // Proširi najčešće skraćenice: "15 pro max" -> "iPhone 15 Pro Max", "s24 ultra" -> "Galaxy S24 Ultra"
        val expandedQuery = expandCommonShorthands(cleanedModelText)
        val catalogCandidates = if (expandedQuery.length >= 2) {
            CatalogDefaults.searchModels(expandedQuery, modelPool, limit = 3)
        } else emptyList()

        // Proveri da li je najbolji katalog kandidat stvarno blizak onome što je korisnik kucao
        val bestMatch = catalogCandidates.firstOrNull { candidate ->
            val qTokens = CatalogDefaults.foldLatin(expandedQuery).split(" ").filter { it.isNotBlank() }
            val cHay = CatalogDefaults.foldLatin(candidate.label)
            qTokens.isNotEmpty() && qTokens.all { cHay.contains(it) }
        }

        val finalBrand: String
        val finalModel: String
        if (bestMatch != null) {
            finalBrand = bestMatch.brand
            finalModel = bestMatch.name
            if (ram.isBlank() && bestMatch.ram.isNotBlank()) ram = bestMatch.ram
        } else {
            val guessed = detectBrand(expandedQuery, brands)
            finalBrand = guessed
            finalModel = if (guessed.isNotBlank() && expandedQuery.startsWith(guessed, ignoreCase = true)) {
                expandedQuery.drop(guessed.length).trim().ifBlank { expandedQuery }
            } else {
                expandedQuery
            }
        }

        return SmartParsedAd(
            catalogMatch = bestMatch,
            brand = finalBrand,
            model = finalModel,
            storage = storage,
            ram = ram,
            batteryHealth = batteryHealth,
            condition = condition,
            price = price,
            currency = currency,
            priceOpen = priceOpen,
            location = location,
            color = color,
            simStatus = simStatus,
            hasWarranty = hasWarranty,
            warrantyMonths = warrantyMonths,
            accessories = accessories,
            extraNotes = extraNotes,
        )
    }

    private fun expandCommonShorthands(text: String): String {
        val t = text.trim()
        val low = t.lowercase()
        return when {
            Regex("^(1[1-8]|x[sr]?)\\s*(pro|max|plus|mini|air|e)?\\b").containsMatchIn(low) && !low.contains("iphone") && !low.contains("xiaomi") && !low.contains("redmi") && !low.contains("oneplus") ->
                "iPhone $t"
            Regex("^s2[0-6]\\b").containsMatchIn(low) && !low.contains("galaxy") && !low.contains("samsung") ->
                "Galaxy $t"
            Regex("^a[1-7]\\d\\b").containsMatchIn(low) && !low.contains("galaxy") && !low.contains("samsung") ->
                "Galaxy $t"
            Regex("^z\\s*(fold|flip)").containsMatchIn(low) && !low.contains("galaxy") ->
                "Galaxy $t"
            Regex("^note\\s*1[1-5]").containsMatchIn(low) && !low.contains("redmi") ->
                "Redmi $t"
            else -> t
        }
    }

    private fun detectBrand(text: String, brands: List<String>): String {
        val low = text.lowercase()
        if (low.contains("iphone") || low.contains("ipad") || low.contains("airpods") || low.contains("apple")) return "Apple"
        if (low.contains("galaxy") || low.contains("samsung")) return "Samsung"
        if (low.contains("redmi") || low.contains("poco") || low.contains("xiaomi")) return "Xiaomi"
        if (low.contains("pixel") || low.contains("google")) return "Google"
        if (low.contains("magic") || low.contains("honor")) return "Honor"
        if (low.contains("pura") || low.contains("huawei")) return "Huawei"
        return brands.firstOrNull { b -> b != "Ostalo" && low.contains(b.lowercase()) }.orEmpty()
    }
}
