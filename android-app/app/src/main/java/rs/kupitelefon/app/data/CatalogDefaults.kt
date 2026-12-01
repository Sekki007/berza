package rs.kupitelefon.app.data

import rs.kupitelefon.app.data.model.CatalogModel
import rs.kupitelefon.app.data.model.CatalogVariant
import rs.kupitelefon.app.data.model.KeyLabelOption
import rs.kupitelefon.app.data.model.PartsKindOption

/**
 * Podrazumevane vrednosti i inteligentno pretraživanje za autocomplete u formi za postavljanje oglasa.
 * Dopunjuje podatke koje server šalje uživo iz baze (katalog + realni oglasi + gradovi).
 */
object CatalogDefaults {

    val defaultBrands: List<String> = listOf(
        "Apple", "Samsung", "Xiaomi", "Honor", "Huawei", "Google",
        "OnePlus", "Motorola", "Realme", "OPPO", "vivo", "Nothing",
        "Nokia", "Sony", "ASUS", "ZTE", "Ostalo",
    )

    val defaultCities: List<String> = listOf(
        "Beograd", "Novi Sad", "Niš", "Kragujevac", "Novi Pazar", "Subotica",
        "Čačak", "Kraljevo", "Pančevo", "Zrenjanin", "Šabac", "Leskovac",
        "Užice", "Valjevo", "Vranje", "Smederevo", "Sombor", "Pirot",
        "Kruševac", "Jagodina", "Požarevac", "Loznica", "Sremska Mitrovica",
        "Zaječar", "Bor", "Kikinda", "Vršac", "Prokuplje", "Paraćin",
        "Ćuprija", "Aranđelovac", "Gornji Milanovac", "Smederevska Palanka",
        "Inđija", "Ruma", "Stara Pazova", "Bačka Palanka", "Vrbas",
        "Bečej", "Senta", "Apatin", "Tutin", "Sjenica", "Raška",
        "Prijepolje", "Priboj", "Ivanjica", "Vrnjačka Banja", "Lazarevac",
        "Obrenovac", "Mladenovac", "Aleksinac", "Negotin", "Knjaževac",
    )

    val defaultDeviceTypes: List<KeyLabelOption> = listOf(
        KeyLabelOption("phone", "Telefon"),
        KeyLabelOption("tablet", "Tablet"),
        KeyLabelOption("watch", "Pametni sat"),
        KeyLabelOption("earbuds", "Slušalice / AirPods"),
        KeyLabelOption("other", "Ostalo"),
    )

    val defaultAccessories: List<KeyLabelOption> = listOf(
        KeyLabelOption("box", "Originalna kutija"),
        KeyLabelOption("charger", "Punjač"),
        KeyLabelOption("cable", "Kabl"),
        KeyLabelOption("glass", "Zaštitno staklo"),
        KeyLabelOption("case", "Maska"),
    )

    val defaultPartsKinds: List<PartsKindOption> = listOf(
        PartsKindOption("maska", "Maska", "cases_protection", "Maska/Futrola"),
        PartsKindOption("charger", "Punjač/kabl", "chargers_cables", "Punjač/Kabl"),
        PartsKindOption("audio", "Slušalice", "audio_accessories", "Slušalice"),
        PartsKindOption("screen", "Ekran/LCD", "other_parts", "Displej/LCD"),
        PartsKindOption("battery", "Baterija", "other_parts", "Baterija"),
        PartsKindOption("other", "Ostalo", "other_parts", "Ostalo"),
    )

    val defaultServiceTypes: List<KeyLabelOption> = listOf(
        KeyLabelOption("screen", "Zamena ekrana"),
        KeyLabelOption("battery", "Zamena baterije"),
        KeyLabelOption("unlock", "Dekodiranje"),
        KeyLabelOption("board", "Popravka ploče"),
        KeyLabelOption("water", "Čišćenje od vode"),
        KeyLabelOption("software", "Softver"),
        KeyLabelOption("diag", "Dijagnostika"),
    )

    val defaultServiceExtras: List<KeyLabelOption> = listOf(
        KeyLabelOption("onsite", "Dolazak na adresu"),
        KeyLabelOption("mail", "Slanje poštom"),
        KeyLabelOption("loaner", "Zamenski telefon"),
        KeyLabelOption("invoice", "Račun/Faktura"),
    )

    private fun m(
        brand: String,
        name: String,
        storages: List<String>,
        ram: String = "",
        colors: List<String> = emptyList(),
        deviceType: String = "phone",
    ): CatalogModel = CatalogModel(
        id = "",
        brand = brand,
        name = name,
        label = if (name.startsWith(brand, ignoreCase = true)) name else "$brand $name",
        variants = storages.map { CatalogVariant(id = "", storage = it) },
        colors = colors,
        ram = ram,
        deviceType = deviceType,
        source = "catalog",
    )

    /** Popularni modeli u Srbiji kao brz 0ms fallback dok se spajaju sa živim katalogom i bazom oglasa. */
    val fallbackModels: List<CatalogModel> = listOf(
        // Apple iPhone
        m("Apple", "iPhone 17 Pro Max", listOf("256GB", "512GB", "1TB"), "12GB", listOf("Black", "Silver", "Natural", "Desert")),
        m("Apple", "iPhone 17 Pro", listOf("256GB", "512GB", "1TB"), "12GB", listOf("Black", "Silver", "Natural")),
        m("Apple", "iPhone 17", listOf("128GB", "256GB", "512GB"), "8GB", listOf("Black", "White", "Blue", "Pink")),
        m("Apple", "iPhone 16 Pro Max", listOf("256GB", "512GB", "1TB"), "8GB", listOf("Desert Titanium", "Natural Titanium", "White Titanium", "Black Titanium")),
        m("Apple", "iPhone 16 Pro", listOf("128GB", "256GB", "512GB", "1TB"), "8GB", listOf("Desert Titanium", "Natural Titanium", "White Titanium", "Black Titanium")),
        m("Apple", "iPhone 16 Plus", listOf("128GB", "256GB", "512GB"), "8GB", listOf("Black", "White", "Pink", "Teal", "Ultramarine")),
        m("Apple", "iPhone 16", listOf("128GB", "256GB", "512GB"), "8GB", listOf("Black", "White", "Pink", "Teal", "Ultramarine")),
        m("Apple", "iPhone 16e", listOf("128GB", "256GB", "512GB"), "8GB", listOf("Black", "White")),
        m("Apple", "iPhone 15 Pro Max", listOf("256GB", "512GB", "1TB"), "8GB", listOf("Natural Titanium", "Blue Titanium", "White Titanium", "Black Titanium")),
        m("Apple", "iPhone 15 Pro", listOf("128GB", "256GB", "512GB", "1TB"), "8GB", listOf("Natural Titanium", "Blue Titanium", "White Titanium", "Black Titanium")),
        m("Apple", "iPhone 15 Plus", listOf("128GB", "256GB", "512GB"), "6GB", listOf("Black", "Blue", "Green", "Yellow", "Pink")),
        m("Apple", "iPhone 15", listOf("128GB", "256GB", "512GB"), "6GB", listOf("Black", "Blue", "Green", "Yellow", "Pink")),
        m("Apple", "iPhone 14 Pro Max", listOf("128GB", "256GB", "512GB", "1TB"), "6GB", listOf("Deep Purple", "Space Black", "Silver", "Gold")),
        m("Apple", "iPhone 14 Pro", listOf("128GB", "256GB", "512GB", "1TB"), "6GB", listOf("Deep Purple", "Space Black", "Silver", "Gold")),
        m("Apple", "iPhone 14 Plus", listOf("128GB", "256GB", "512GB"), "6GB", listOf("Midnight", "Starlight", "Blue", "Purple", "Red")),
        m("Apple", "iPhone 14", listOf("128GB", "256GB", "512GB"), "6GB", listOf("Midnight", "Starlight", "Blue", "Purple", "Red")),
        m("Apple", "iPhone 13 Pro Max", listOf("128GB", "256GB", "512GB", "1TB"), "6GB", listOf("Graphite", "Sierra Blue", "Silver", "Gold", "Alpine Green")),
        m("Apple", "iPhone 13 Pro", listOf("128GB", "256GB", "512GB", "1TB"), "6GB", listOf("Graphite", "Sierra Blue", "Silver", "Gold", "Alpine Green")),
        m("Apple", "iPhone 13 mini", listOf("128GB", "256GB", "512GB"), "4GB", listOf("Midnight", "Starlight", "Blue", "Pink", "Green")),
        m("Apple", "iPhone 13", listOf("128GB", "256GB", "512GB"), "4GB", listOf("Midnight", "Starlight", "Blue", "Pink", "Green", "Red")),
        m("Apple", "iPhone 12 Pro Max", listOf("128GB", "256GB", "512GB"), "6GB", listOf("Graphite", "Pacific Blue", "Silver", "Gold")),
        m("Apple", "iPhone 12 Pro", listOf("128GB", "256GB", "512GB"), "6GB", listOf("Graphite", "Pacific Blue", "Silver", "Gold")),
        m("Apple", "iPhone 12", listOf("64GB", "128GB", "256GB"), "4GB", listOf("Black", "White", "Blue", "Green", "Red", "Purple")),
        m("Apple", "iPhone 11 Pro Max", listOf("64GB", "256GB", "512GB"), "4GB", listOf("Midnight Green", "Space Gray", "Silver", "Gold")),
        m("Apple", "iPhone 11 Pro", listOf("64GB", "256GB", "512GB"), "4GB", listOf("Midnight Green", "Space Gray", "Silver", "Gold")),
        m("Apple", "iPhone 11", listOf("64GB", "128GB", "256GB"), "4GB", listOf("Black", "White", "Green", "Yellow", "Purple", "Red")),
        m("Apple", "iPhone SE (2022)", listOf("64GB", "128GB", "256GB"), "4GB", listOf("Midnight", "Starlight", "Red")),
        // Samsung Galaxy
        m("Samsung", "Galaxy S25 Ultra", listOf("256GB", "512GB", "1TB"), "12GB", listOf("Titanium Black", "Titanium Gray", "Titanium Silverblue", "Titanium Whitesilver")),
        m("Samsung", "Galaxy S25+", listOf("256GB", "512GB"), "12GB", listOf("Navy", "Icyblue", "Mint", "Silver Shadow")),
        m("Samsung", "Galaxy S25", listOf("128GB", "256GB", "512GB"), "12GB", listOf("Navy", "Icyblue", "Mint", "Silver Shadow")),
        m("Samsung", "Galaxy S24 Ultra", listOf("256GB", "512GB", "1TB"), "12GB", listOf("Titanium Black", "Titanium Gray", "Titanium Violet", "Titanium Yellow")),
        m("Samsung", "Galaxy S24+", listOf("256GB", "512GB"), "12GB", listOf("Onyx Black", "Marble Gray", "Cobalt Violet", "Amber Yellow")),
        m("Samsung", "Galaxy S24", listOf("128GB", "256GB"), "8GB", listOf("Onyx Black", "Marble Gray", "Cobalt Violet", "Amber Yellow")),
        m("Samsung", "Galaxy S24 FE", listOf("128GB", "256GB"), "8GB", listOf("Graphite", "Blue", "Mint", "Gray")),
        m("Samsung", "Galaxy S23 Ultra", listOf("256GB", "512GB", "1TB"), "12GB", listOf("Phantom Black", "Green", "Cream", "Lavender")),
        m("Samsung", "Galaxy S23+", listOf("256GB", "512GB"), "8GB", listOf("Phantom Black", "Cream", "Green", "Lavender")),
        m("Samsung", "Galaxy S23", listOf("128GB", "256GB"), "8GB", listOf("Phantom Black", "Cream", "Green", "Lavender")),
        m("Samsung", "Galaxy S22 Ultra", listOf("128GB", "256GB", "512GB"), "12GB", listOf("Phantom Black", "Burgundy", "Green", "White")),
        m("Samsung", "Galaxy Z Fold6", listOf("256GB", "512GB", "1TB"), "12GB", listOf("Silver Shadow", "Navy", "Pink")),
        m("Samsung", "Galaxy Z Flip6", listOf("256GB", "512GB"), "12GB", listOf("Silver Shadow", "Blue", "Mint", "Yellow")),
        m("Samsung", "Galaxy Z Fold5", listOf("256GB", "512GB", "1TB"), "12GB", listOf("Icy Blue", "Phantom Black", "Cream")),
        m("Samsung", "Galaxy Z Flip5", listOf("256GB", "512GB"), "8GB", listOf("Mint", "Graphite", "Cream", "Lavender")),
        m("Samsung", "Galaxy A56 5G", listOf("128GB", "256GB"), "8GB", listOf("Graphite", "Lightgray", "Olive", "Pink")),
        m("Samsung", "Galaxy A55 5G", listOf("128GB", "256GB"), "8GB", listOf("Awesome Navy", "Awesome Iceblue", "Awesome Lilac", "Awesome Lemon")),
        m("Samsung", "Galaxy A54 5G", listOf("128GB", "256GB"), "8GB", listOf("Awesome Graphite", "Awesome White", "Awesome Violet", "Awesome Lime")),
        m("Samsung", "Galaxy A35 5G", listOf("128GB", "256GB"), "8GB", listOf("Awesome Navy", "Awesome Iceblue", "Awesome Lilac")),
        m("Samsung", "Galaxy A25 5G", listOf("128GB", "256GB"), "6GB", listOf("Brave Black", "Blue", "Yellow")),
        m("Samsung", "Galaxy A16", listOf("128GB", "256GB"), "4GB", listOf("Black", "Gray", "Light Green")),
        // Xiaomi / Redmi / POCO
        m("Xiaomi", "Xiaomi 15 Ultra", listOf("512GB", "1TB"), "16GB", listOf("Black", "White", "Silver Chrome")),
        m("Xiaomi", "Xiaomi 15", listOf("256GB", "512GB"), "12GB", listOf("Black", "White", "Green")),
        m("Xiaomi", "Xiaomi 14 Ultra", listOf("512GB"), "16GB", listOf("Black", "White")),
        m("Xiaomi", "Xiaomi 14T Pro", listOf("256GB", "512GB", "1TB"), "12GB", listOf("Titan Gray", "Titan Blue", "Titan Black")),
        m("Xiaomi", "Xiaomi 14T", listOf("256GB", "512GB"), "12GB", listOf("Titan Gray", "Titan Blue", "Titan Black")),
        m("Xiaomi", "Xiaomi 14", listOf("256GB", "512GB"), "12GB", listOf("Black", "White", "Jade Green")),
        m("Xiaomi", "Xiaomi 13T Pro", listOf("256GB", "512GB"), "12GB", listOf("Black", "Alpine Blue", "Meadow Green")),
        m("Xiaomi", "Redmi Note 14 Pro+ 5G", listOf("256GB", "512GB"), "12GB", listOf("Midnight Black", "Frost Blue", "Lavender Purple")),
        m("Xiaomi", "Redmi Note 14 Pro 5G", listOf("256GB", "512GB"), "8GB", listOf("Midnight Black", "Coral Green", "Lavender Purple")),
        m("Xiaomi", "Redmi Note 14", listOf("128GB", "256GB"), "8GB", listOf("Midnight Black", "Mist Purple", "Ocean Blue")),
        m("Xiaomi", "Redmi Note 13 Pro+ 5G", listOf("256GB", "512GB"), "12GB", listOf("Midnight Black", "Moonlight White", "Aurora Purple")),
        m("Xiaomi", "Redmi Note 13 Pro 5G", listOf("256GB", "512GB"), "8GB", listOf("Midnight Black", "Ocean Teal", "Aurora Purple")),
        m("Xiaomi", "Redmi Note 13", listOf("128GB", "256GB"), "8GB", listOf("Midnight Black", "Mint Green", "Ice Blue")),
        m("Xiaomi", "POCO X7 Pro", listOf("256GB", "512GB"), "12GB", listOf("Black", "Green", "Yellow")),
        m("Xiaomi", "POCO F6 Pro", listOf("256GB", "512GB", "1TB"), "12GB", listOf("Black", "White")),
        // Honor / Huawei / Google / OnePlus / Motorola
        m("Honor", "Magic7 Pro", listOf("512GB"), "12GB", listOf("Lunar Shadow Grey", "Breeze Blue", "Black")),
        m("Honor", "Magic6 Pro", listOf("512GB"), "12GB", listOf("Black", "Epi Green")),
        m("Honor", "Honor 200 Pro", listOf("512GB"), "12GB", listOf("Ocean Cyan", "Moonlight White", "Black")),
        m("Honor", "Honor 200", listOf("256GB", "512GB"), "8GB", listOf("Emerald Green", "Moonlight White", "Black")),
        m("Honor", "Honor Magic7 Lite", listOf("256GB", "512GB"), "8GB", listOf("Titanium Purple", "Titanium Black")),
        m("Huawei", "Pura 70 Ultra", listOf("512GB"), "16GB", listOf("Black", "Green", "Brown")),
        m("Huawei", "Pura 70 Pro", listOf("512GB"), "12GB", listOf("Black", "White")),
        m("Huawei", "P60 Pro", listOf("256GB", "512GB"), "8GB", listOf("Rococo Pearl", "Black")),
        m("Google", "Pixel 9 Pro XL", listOf("128GB", "256GB", "512GB", "1TB"), "16GB", listOf("Obsidian", "Porcelain", "Hazel", "Rose Quartz")),
        m("Google", "Pixel 9 Pro", listOf("128GB", "256GB", "512GB"), "16GB", listOf("Obsidian", "Porcelain", "Hazel", "Rose Quartz")),
        m("Google", "Pixel 9", listOf("128GB", "256GB"), "12GB", listOf("Obsidian", "Porcelain", "Wintergreen", "Peony")),
        m("Google", "Pixel 8 Pro", listOf("128GB", "256GB", "512GB"), "12GB", listOf("Obsidian", "Porcelain", "Bay")),
        m("Google", "Pixel 8", listOf("128GB", "256GB"), "8GB", listOf("Obsidian", "Hazel", "Rose")),
        m("OnePlus", "OnePlus 13", listOf("256GB", "512GB"), "16GB", listOf("Black Eclipse", "Midnight Ocean", "Arctic Dawn")),
        m("OnePlus", "OnePlus 12", listOf("256GB", "512GB"), "16GB", listOf("Flowy Emerald", "Silky Black")),
        m("Motorola", "Edge 50 Ultra", listOf("512GB", "1TB"), "16GB", listOf("Forest Grey", "Nordic Wood", "Peach Fuzz")),
        m("Motorola", "Edge 50 Pro", listOf("256GB", "512GB"), "12GB", listOf("Black Beauty", "Luxe Lavender", "Moonlight Pearl")),
        m("Nothing", "Phone (2a)", listOf("128GB", "256GB"), "12GB", listOf("Black", "Milk")),
    )

    /** Normalizuje srpsku latinicu (č, ć, ž, š, đ) za tolerantno pretraživanje bez kvačica. */
    fun foldLatin(text: String): String = text
        .lowercase()
        .replace('č', 'c')
        .replace('ć', 'c')
        .replace('ž', 'z')
        .replace('š', 's')
        .replace("đ", "dj")
        .trim()

    /** Spaja server katalog, modele iz baze oglasa i lokalni fallback bez duplikata. */
    fun mergeModels(
        serverCatalog: List<CatalogModel>,
        serverDbModels: List<CatalogModel>,
    ): List<CatalogModel> {
        val seen = LinkedHashSet<String>()
        val result = ArrayList<CatalogModel>()

        fun addModel(model: CatalogModel) {
            val lbl = model.label.ifBlank {
                if (model.brand.isNotBlank() && !model.name.startsWith(model.brand, ignoreCase = true)) {
                    "${model.brand} ${model.name}".trim()
                } else {
                    model.name.trim()
                }
            }
            if (lbl.isBlank()) return
            val key = foldLatin(lbl).replace(Regex("\\s+"), " ")
            if (seen.add(key)) {
                result.add(model.copy(label = lbl))
            }
        }

        serverCatalog.forEach(::addModel)
        serverDbModels.forEach(::addModel)
        fallbackModels.forEach(::addModel)
        return result
    }

    /** Spaja gradove sa servera sa punom listom gradova Srbije bez duplikata. */
    fun mergeCities(serverCities: List<String>): List<String> {
        val seen = LinkedHashSet<String>()
        val result = ArrayList<String>()
        (serverCities + defaultCities).forEach { raw ->
            val city = raw.trim()
            if (city.isNotBlank() && seen.add(foldLatin(city))) {
                result.add(city)
            }
        }
        return result
    }

    /** Rangira modele po relevantnosti (prefix > sve reči > podstring), sa prioritetom za katalog/bazu. */
    fun searchModels(
        query: String,
        pool: List<CatalogModel>,
        brandFilter: String = "",
        limit: Int = 8,
    ): List<CatalogModel> {
        val qFold = foldLatin(query)
        val bFold = foldLatin(brandFilter)
        val tokens = qFold.split(Regex("[\\s,/+\\-]+")).filter { it.isNotBlank() }

        val filtered = pool.mapNotNull { item ->
            val hay = foldLatin("${item.brand} ${item.name} ${item.label}")
            if (bFold.isNotBlank() && foldLatin(item.brand) != bFold && !hay.contains(bFold)) {
                return@mapNotNull null
            }
            if (tokens.isEmpty()) {
                val baseScore = if (item.id.isNotBlank()) 30 else if (item.source == "db") 20 else 10
                return@mapNotNull item to baseScore
            }
            if (!tokens.all { hay.contains(it) }) return@mapNotNull null

            val labelFold = foldLatin(item.label)
            val nameFold = foldLatin(item.name)
            var score = 0
            if (nameFold == qFold || labelFold == qFold) score += 200
            else if (nameFold.startsWith(qFold) || labelFold.startsWith(qFold)) score += 120
            else if (tokens.firstOrNull()?.let { nameFold.startsWith(it) } == true) score += 70
            else score += 40

            if (item.id.isNotBlank()) score += 15 // Server katalog ima ID za povezivanje
            else if (item.source == "db") score += 10 // Realan model iz baze oglasa

            item to score
        }

        return filtered
            .sortedWith(compareByDescending<Pair<CatalogModel, Int>> { it.second }.thenBy { it.first.label.length })
            .take(limit)
            .map { it.first }
    }

    /** Filtrira listu gradova (npr. "novi" -> Novi Sad, Novi Pazar; "cacak" -> Čačak). */
    fun searchCities(query: String, cities: List<String>, limit: Int = 7): List<String> {
        val q = foldLatin(query)
        if (q.isBlank()) return cities.take(limit)
        return cities
            .mapNotNull { city ->
                val f = foldLatin(city)
                when {
                    f == q -> city to 100
                    f.startsWith(q) -> city to 80
                    f.contains(q) -> city to 40
                    else -> null
                }
            }
            .sortedWith(compareByDescending<Pair<String, Int>> { it.second }.thenBy { it.first.length })
            .take(limit)
            .map { it.first }
    }
}
