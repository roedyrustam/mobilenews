<?php
/**
 * Mobile News Geo / Regional Targeting.
 *
 * Provides:
 * - Indonesian province/region dictionary (38 provinces + major cities/regencies)
 * - IP geolocation (cached) and automatic region resolution
 * - Automatic post geo-classification on save (+ one-time backfill)
 * - Regional posts query used by the Regional News page template
 * - Local news query used by the homepage AJAX section
 * - Geo meta tags and schema.org Place helpers for SEO
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Lowercase helper that prefers mbstring when available.
 */
function mobilenews_geo_lower($text)
{
    return function_exists('mb_strtolower') ? mb_strtolower((string) $text, 'UTF-8') : strtolower((string) $text);
}

/**
 * Province dictionary: canonical name => code, coordinates, major cities/regencies.
 * Filterable via `mobilenews_geo_regions`.
 */
function mobilenews_get_geo_regions()
{
    static $regions = null;
    if (null !== $regions) {
        return $regions;
    }

    $raw = array(
        'Aceh' => array('ID-AC', 5.5483, 95.3238, array('Banda Aceh', 'Sabang', 'Lhokseumawe', 'Langsa', 'Subulussalam', 'Aceh Besar', 'Pidie', 'Bireuen', 'Aceh Selatan', 'Aceh Timur', 'Aceh Tengah', 'Gayo', 'Simeulue', 'Tapaktuan', 'Meulaboh', 'Lhoksukon', 'Takengon')),
        'Sumatera Utara' => array('ID-SU', 3.5952, 98.6722, array('Medan', 'Binjai', 'Deli Serdang', 'Karo', 'Simalungun', 'Pematangsiantar', 'Tebing Tinggi', 'Tanjungbalai', 'Sibolga', 'Padangsidimpuan', 'Mandailing Natal', 'Nias', 'Toba', 'Samosir', 'Dairi', 'Langkat', 'Asahan', 'Labuhanbatu', 'Tapanuli', 'Gunungsitoli')),
        'Sumatera Barat' => array('ID-SB', -0.9471, 100.4172, array('Padang', 'Bukittinggi', 'Payakumbuh', 'Pariaman', 'Solok', 'Sawahlunto', 'Padang Panjang', 'Agam', 'Tanah Datar', 'Pesisir Selatan', 'Pasaman', 'Sijunjung', 'Dharmasraya', 'Mentawai', 'Lima Puluh Kota', 'Solok Selatan', 'Pasaman Barat')),
        'Riau' => array('ID-RI', 0.5071, 101.4478, array('Pekanbaru', 'Dumai', 'Kampar', 'Siak', 'Bengkalis', 'Rokan Hilir', 'Rokan Hulu', 'Indragiri Hulu', 'Indragiri Hilir', 'Pelalawan', 'Kuantan Singingi', 'Meranti', 'Kepulauan Meranti')),
        'Kepulauan Riau' => array('ID-KR', 0.9186, 104.4467, array('Tanjung Pinang', 'Batam', 'Bintan', 'Karimun', 'Lingga', 'Natuna', 'Anambas', 'Kepulauan Anambas')),
        'Jambi' => array('ID-JA', -1.6101, 103.6131, array('Sungai Penuh', 'Muaro Jambi', 'Batanghari', 'Sarolangun', 'Merangin', 'Bungo', 'Muara Bungo', 'Tebo', 'Tanjung Jabung', 'Kerinci')),
        'Sumatera Selatan' => array('ID-SS', -2.9761, 104.7754, array('Palembang', 'Prabumulih', 'Pagar Alam', 'Lubuklinggau', 'Ogan Komering', 'Ogan Ilir', 'Muara Enim', 'Lahat', 'Musi Banyuasin', 'Musi Rawas', 'Banyuasin', 'Empat Lawang', 'Penukal Abab', 'OKI', 'OKU', 'Musi Rawas Utara')),
        'Kepulauan Bangka Belitung' => array('ID-BB', -2.1291, 106.1134, array('Pangkal Pinang', 'Bangka', 'Belitung', 'Bangka Barat', 'Bangka Tengah', 'Bangka Selatan', 'Belitung Timur')),
        'Bengkulu' => array('ID-BE', -3.7928, 102.2608, array('Bengkulu', 'Rejang Lebong', 'Seluma', 'Mukomuko', 'Lebong', 'Kepahiang', 'Enggano', 'Bengkulu Utara', 'Bengkulu Selatan')),
        'Lampung' => array('ID-LA', -5.3971, 105.2668, array('Bandar Lampung', 'Lampung Selatan', 'Lampung Tengah', 'Lampung Timur', 'Lampung Barat', 'Lampung Utara', 'Tulang Bawang', 'Tanggamus', 'Pringsewu', 'Pesawaran', 'Mesuji', 'Way Kanan', 'Pesisir Barat')),
        'Banten' => array('ID-BT', -6.1104, 106.1500, array('Serang', 'Cilegon', 'Tangerang', 'Tangerang Selatan', 'Pandeglang', 'Lebak', 'Rangkasbitung', 'Ciputat', 'BSD')),
        'DKI Jakarta' => array('ID-JK', -6.2088, 106.8456, array('Jakarta', 'Jakarta Selatan', 'Jakarta Timur', 'Jakarta Barat', 'Jakarta Utara', 'Jakarta Pusat', 'Kepulauan Seribu')),
        'Jawa Barat' => array('ID-JB', -6.9175, 107.6191, array('Bandung', 'Bekasi', 'Depok', 'Bogor', 'Cimahi', 'Sukabumi', 'Tasikmalaya', 'Banjar', 'Cirebon', 'Indramayu', 'Subang', 'Purwakarta', 'Karawang', 'Garut', 'Cianjur', 'Sumedang', 'Majalengka', 'Kuningan', 'Ciamis', 'Pangandaran', 'Bandung Barat')),
        'Jawa Tengah' => array('ID-JT', -6.9932, 110.4203, array('Semarang', 'Surakarta', 'Solo', 'Magelang', 'Salatiga', 'Pekalongan', 'Tegal', 'Kudus', 'Jepara', 'Pati', 'Rembang', 'Blora', 'Grobogan', 'Demak', 'Kendal', 'Batang', 'Temanggung', 'Wonosobo', 'Purworejo', 'Kebumen', 'Cilacap', 'Banyumas', 'Purbalingga', 'Banjarnegara', 'Wonogiri', 'Karanganyar', 'Sragen', 'Boyolali', 'Klaten', 'Sukoharjo', 'Brebes', 'Pemalang')),
        'DI Yogyakarta' => array('ID-YO', -7.7956, 110.3695, array('Yogyakarta', 'Jogja', 'Jogjakarta', 'Sleman', 'Bantul', 'Gunungkidul', 'Kulon Progo', 'Wonosari', 'Wates')),
        'Jawa Timur' => array('ID-JI', -7.2575, 112.7521, array('Surabaya', 'Malang', 'Sidoarjo', 'Gresik', 'Mojokerto', 'Jombang', 'Lamongan', 'Tuban', 'Bojonegoro', 'Ngawi', 'Madiun', 'Magetan', 'Ponorogo', 'Pacitan', 'Trenggalek', 'Tulungagung', 'Blitar', 'Kediri', 'Nganjuk', 'Pasuruan', 'Probolinggo', 'Lumajang', 'Jember', 'Bondowoso', 'Situbondo', 'Banyuwangi', 'Pamekasan', 'Sampang', 'Sumenep', 'Bangkalan', 'Madura')),
        'Bali' => array('ID-BA', -8.6705, 115.2126, array('Denpasar', 'Badung', 'Gianyar', 'Tabanan', 'Buleleng', 'Singaraja', 'Klungkung', 'Bangli', 'Karangasem', 'Jembrana', 'Ubud', 'Kuta', 'Sanur', 'Nusa Dua', 'Canggu', 'Jimbaran')),
        'Nusa Tenggara Barat' => array('ID-NB', -8.5833, 116.1167, array('Mataram', 'Lombok', 'Sumbawa', 'Bima', 'Dompu', 'Lombok Barat', 'Lombok Tengah', 'Lombok Timur', 'Lombok Utara', 'Sumbawa Barat', 'Sumbawa Besar', 'Raba', 'Praya', 'Selong', 'Gili')),
        'Nusa Tenggara Timur' => array('ID-NT', -10.1772, 123.6070, array('Kupang', 'Flores', 'Sumba', 'Timor', 'Rote', 'Alor', 'Lembata', 'Ende', 'Maumere', 'Larantuka', 'Ruteng', 'Bajawa', 'Waingapu', 'Soe', 'Atambua', 'Kalabahi', 'Labuan Bajo', 'Manggarai', 'Nagekeo', 'Ngada')),
        'Kalimantan Barat' => array('ID-KB', -0.0263, 109.3425, array('Pontianak', 'Singkawang', 'Kubu Raya', 'Sanggau', 'Sintang', 'Kapuas', 'Sekadau', 'Melawi', 'Landak', 'Bengkayang', 'Sambas', 'Ketapang', 'Kayong Utara', 'Mempawah')),
        'Kalimantan Tengah' => array('ID-KT', -2.2080, 113.9167, array('Palangka Raya', 'Kotawaringin', 'Sampit', 'Pangkalan Bun', 'Katingan', 'Kapuas', 'Barito', 'Seruyan', 'Sukamara', 'Lamandau', 'Gunung Mas', 'Murung Raya', 'Pulang Pisau')),
        'Kalimantan Selatan' => array('ID-KS', -3.3186, 114.5944, array('Banjarmasin', 'Banjarbaru', 'Martapura', 'Tanah Laut', 'Tanah Bumbu', 'Kotabaru', 'Barito Kuala', 'Tapin', 'Hulu Sungai', 'Tabalong', 'Balangan')),
        'Kalimantan Timur' => array('ID-KI', -0.5022, 117.1536, array('Samarinda', 'Balikpapan', 'Bontang', 'Kutai', 'Tenggarong', 'Berau', 'Tanjung Redeb', 'Paser', 'Penajam', 'Mahakam Ulu')),
        'Kalimantan Utara' => array('ID-KU', 2.8363, 117.3663, array('Tanjung Selor', 'Tarakan', 'Bulungan', 'Malinau', 'Nunukan', 'Tana Tidung')),
        'Sulawesi Utara' => array('ID-SA', 1.4748, 124.8421, array('Manado', 'Bitung', 'Tomohon', 'Kotamobagu', 'Minahasa', 'Minahasa Selatan', 'Minahasa Tenggara', 'Minahasa Utara', 'Bolaang Mongondow', 'Sangihe', 'Talaud', 'Sitaro')),
        'Gorontalo' => array('ID-GO', 0.5435, 123.0568, array('Gorontalo', 'Boalemo', 'Bone Bolango', 'Pohuwato', 'Gorontalo Utara')),
        'Sulawesi Tengah' => array('ID-ST', -0.9003, 119.8780, array('Palu', 'Donggala', 'Parigi Moutong', 'Poso', 'Tojo Una-Una', 'Toli-Toli', 'Buol', 'Morowali', 'Morowali Utara', 'Banggai', 'Banggai Kepulauan', 'Banggai Laut', 'Sigi', 'Luwuk')),
        'Sulawesi Barat' => array('ID-SR', -2.6806, 118.8861, array('Mamuju', 'Majene', 'Polewali Mandar', 'Polewali', 'Mamasa', 'Pasangkayu', 'Mamuju Tengah')),
        'Sulawesi Selatan' => array('ID-SN', -5.1477, 119.4327, array('Makassar', 'Parepare', 'Palopo', 'Gowa', 'Maros', 'Pangkajene', 'Pangkep', 'Barru', 'Bone', 'Sinjai', 'Bulukumba', 'Bantaeng', 'Jeneponto', 'Takalar', 'Selayar', 'Kepulauan Selayar', 'Soppeng', 'Wajo', 'Sidenreng Rappang', 'Sidenreng', 'Enrekang', 'Luwu', 'Luwu Utara', 'Luwu Timur', 'Tana Toraja', 'Toraja', 'Toraja Utara', 'Pinrang')),
        'Sulawesi Tenggara' => array('ID-SG', -3.9985, 122.5127, array('Kendari', 'Baubau', 'Konawe', 'Konawe Selatan', 'Konawe Utara', 'Konawe Kepulauan', 'Kolaka', 'Kolaka Timur', 'Kolaka Utara', 'Bombana', 'Muna', 'Muna Barat', 'Buton', 'Buton Selatan', 'Buton Tengah', 'Buton Utara', 'Wakatobi')),
        'Maluku' => array('ID-MA', -3.6954, 128.1814, array('Ambon', 'Tual', 'Maluku Tengah', 'Maluku Tenggara', 'Maluku Barat Daya', 'Buru', 'Buru Selatan', 'Seram', 'Seram Bagian Barat', 'Seram Bagian Timur', 'Kepulauan Aru', 'Kepulauan Tanimbar', 'Kepulauan Sula', 'Saparua', 'Banda')),
        'Maluku Utara' => array('ID-MU', 0.7373, 127.5588, array('Sofifi', 'Ternate', 'Tidore', 'Halmahera', 'Halmahera Barat', 'Halmahera Tengah', 'Halmahera Timur', 'Halmahera Selatan', 'Halmahera Utara', 'Morotai', 'Sula', 'Taliabu', 'Obi')),
        'Papua' => array('ID-PA', -2.5916, 140.6690, array('Jayapura', 'Sentani', 'Biak', 'Biak Numfor', 'Yapen', 'Waropen', 'Sarmi', 'Keerom', 'Supiori', 'Mamberamo Raya', 'Yalimo', 'Lanny Jaya', 'Nduga', 'Puncak', 'Puncak Jaya', 'Mimika', 'Timika', 'Asmat', 'Mappi', 'Boven Digoel')),
        'Papua Barat' => array('ID-PB', -0.8615, 134.0783, array('Manokwari', 'Sorong', 'Fakfak', 'Kaimana', 'Teluk Bintuni', 'Bintuni', 'Teluk Wondama', 'Wondama', 'Raja Ampat', 'Waisai', 'Teminabuan', 'Maybrat')),
        'Papua Barat Daya' => array('ID-PD', -0.8762, 131.2558, array('Sorong', 'Kota Sorong', 'Raja Ampat', 'Waisai', 'Sorong Selatan', 'Teminabuan', 'Maybrat', 'Tambrauw')),
        'Papua Tengah' => array('ID-PT', -3.3678, 135.4964, array('Nabire', 'Paniai', 'Deiyai', 'Dogiyai', 'Intan Jaya', 'Doga', 'Madi', 'Enarotali')),
        'Papua Pegunungan' => array('ID-PE', -4.0963, 138.9442, array('Wamena', 'Jayawijaya', 'Lanny Jaya', 'Tolikara', 'Yalimo', 'Nduga', 'Yahukimo', 'Mamberamo Tengah', 'Tiom', 'Kobagma')),
        'Papua Selatan' => array('ID-PS', -8.4932, 140.4018, array('Merauke', 'Asmat', 'Mappi', 'Boven Digoel', 'Tanah Miring', 'Agats', 'Kepi')),
    );

    $regions = array();
    foreach ($raw as $name => $data) {
        $regions[$name] = array(
            'name' => $name,
            'code' => $data[0],
            'lat' => (float) $data[1],
            'lng' => (float) $data[2],
            'cities' => array_values(array_unique($data[3])),
        );
    }

    $regions = apply_filters('mobilenews_geo_regions', $regions);
    return is_array($regions) ? $regions : array();
}

/**
 * Normalize a region/city string (lowercase, trim, known abbreviations).
 */
function mobilenews_normalize_region_name($value)
{
    $value = trim((string) $value);
    if ('' === $value) {
        return '';
    }

    $value = mobilenews_geo_lower($value);
    $value = preg_replace('/\s+/', ' ', $value);
    $value = trim(str_replace(array('provinsi ', 'propinsi '), '', $value));

    $aliases = array(
        'jakarta' => 'dki jakarta',
        'dki' => 'dki jakarta',
        'jakarta raya' => 'dki jakarta',
        'jogja' => 'di yogyakarta',
        'jogjakarta' => 'di yogyakarta',
        'yogyakarta' => 'di yogyakarta',
        'diy' => 'di yogyakarta',
        'ntb' => 'nusa tenggara barat',
        'ntt' => 'nusa tenggara timur',
        'sumut' => 'sumatera utara',
        'sumbar' => 'sumatera barat',
        'sumsel' => 'sumatera selatan',
        'kepri' => 'kepulauan riau',
        'babel' => 'kepulauan bangka belitung',
        'bangka belitung' => 'kepulauan bangka belitung',
        'jabar' => 'jawa barat',
        'jateng' => 'jawa tengah',
        'jatim' => 'jawa timur',
        'kalbar' => 'kalimantan barat',
        'kalteng' => 'kalimantan tengah',
        'kalsel' => 'kalimantan selatan',
        'kaltim' => 'kalimantan timur',
        'kaltara' => 'kalimantan utara',
        'sulut' => 'sulawesi utara',
        'sulteng' => 'sulawesi tengah',
        'sulsel' => 'sulawesi selatan',
        'sultra' => 'sulawesi tenggara',
        'sulbar' => 'sulawesi barat',
        'papbar' => 'papua barat',
        'pabar' => 'papua barat',
        // English region names returned by geolocation providers.
        'special capital region of jakarta' => 'dki jakarta',
        'special region of yogyakarta' => 'di yogyakarta',
        'west java' => 'jawa barat',
        'central java' => 'jawa tengah',
        'east java' => 'jawa timur',
        'west kalimantan' => 'kalimantan barat',
        'central kalimantan' => 'kalimantan tengah',
        'south kalimantan' => 'kalimantan selatan',
        'east kalimantan' => 'kalimantan timur',
        'north kalimantan' => 'kalimantan utara',
        'north sumatra' => 'sumatera utara',
        'west sumatra' => 'sumatera barat',
        'south sumatra' => 'sumatera selatan',
        'riau islands' => 'kepulauan riau',
        'bangka belitung islands' => 'kepulauan bangka belitung',
        'west nusa tenggara' => 'nusa tenggara barat',
        'east nusa tenggara' => 'nusa tenggara timur',
        'north sulawesi' => 'sulawesi utara',
        'central sulawesi' => 'sulawesi tengah',
        'south sulawesi' => 'sulawesi selatan',
        'southeast sulawesi' => 'sulawesi tenggara',
        'west sulawesi' => 'sulawesi barat',
        'north maluku' => 'maluku utara',
        'west papua' => 'papua barat',
        'southwest papua' => 'papua barat daya',
        'central papua' => 'papua tengah',
        'highland papua' => 'papua pegunungan',
        'south papua' => 'papua selatan',
    );

    if (isset($aliases[$value])) {
        $value = $aliases[$value];
    }

    return $value;
}

/**
 * Lookup table: normalized name/city/alias => canonical province.
 */
function mobilenews_get_geo_region_lookup()
{
    static $lookup = null;
    if (null !== $lookup) {
        return $lookup;
    }

    $lookup = array();
    foreach (mobilenews_get_geo_regions() as $name => $data) {
        $lookup[mobilenews_normalize_region_name($name)] = $name;
        if (!empty($data['cities']) && is_array($data['cities'])) {
            foreach ($data['cities'] as $city) {
                $key = mobilenews_normalize_region_name($city);
                if ('' !== $key && !isset($lookup[$key])) {
                    $lookup[$key] = $name;
                }
            }
        }
    }

    // Common city -> province aliases not listed as canonical city names.
    $city_aliases = array(
        'jakarta selatan' => 'DKI Jakarta',
        'jakarta timur' => 'DKI Jakarta',
        'jakarta barat' => 'DKI Jakarta',
        'jakarta utara' => 'DKI Jakarta',
        'jakarta pusat' => 'DKI Jakarta',
        'tangerang selatan' => 'Banten',
        'bandung barat' => 'Jawa Barat',
        'surakarta' => 'Jawa Tengah',
        'yogyakarta' => 'DI Yogyakarta',
        'jogjakarta' => 'DI Yogyakarta',
        'denpasar' => 'Bali',
        'makassar' => 'Sulawesi Selatan',
        'ujung pandang' => 'Sulawesi Selatan',
        'balikpapan' => 'Kalimantan Timur',
        'batam' => 'Kepulauan Riau',
        'palembang' => 'Sumatera Selatan',
        'medan' => 'Sumatera Utara',
        'semarang' => 'Jawa Tengah',
        'surabaya' => 'Jawa Timur',
    );
    foreach ($city_aliases as $alias => $province) {
        if (!isset($lookup[$alias]) && isset($lookup[mobilenews_normalize_region_name($province)])) {
            $lookup[$alias] = $province;
        }
    }

    return $lookup;
}

/**
 * Resolve any region/city/alias string to a canonical province name.
 */
function mobilenews_resolve_region($value)
{
    $key = mobilenews_normalize_region_name($value);
    if ('' === $key) {
        return '';
    }
    $lookup = mobilenews_get_geo_region_lookup();
    return isset($lookup[$key]) ? $lookup[$key] : '';
}

/**
 * Selectable region choices (honors Theme Option `geo_regions` custom coverage list).
 */
function mobilenews_get_geo_region_choices()
{
    static $choices = null;
    if (null !== $choices) {
        return $choices;
    }

    $choices = array();
    $custom = (function_exists('mobilenews_get_option')) ? mobilenews_get_option('geo_regions', '') : '';
    if (is_string($custom) && '' !== trim($custom)) {
        $lines = preg_split('/\r\n|\r|\n/', $custom);
        foreach ((array) $lines as $line) {
            $line = trim((string) $line);
            if ('' === $line) {
                continue;
            }
            $canonical = mobilenews_resolve_region($line);
            $label = $canonical ? $canonical : sanitize_text_field($line);
            if ('' !== $label) {
                $choices[$label] = $label;
            }
        }
        if (!empty($choices)) {
            return $choices;
        }
    }

    foreach (mobilenews_get_geo_regions() as $name => $data) {
        $choices[$name] = $name;
    }
    return $choices;
}

/**
 * Resolve known province OR accept a custom choice from `geo_regions`.
 */
function mobilenews_resolve_region_or_custom($value)
{
    $canonical = mobilenews_resolve_region($value);
    if ('' !== $canonical) {
        return $canonical;
    }
    $raw = trim(sanitize_text_field((string) $value));
    if ('' === $raw) {
        return '';
    }
    $choices = mobilenews_get_geo_region_choices();
    return isset($choices[$raw]) ? $raw : '';
}

/**
 * Return code/coordinates metadata for a canonical province.
 */
function mobilenews_get_geo_region_meta($region)
{
    $canonical = mobilenews_resolve_region($region);
    if ('' === $canonical) {
        $canonical = (string) $region;
    }
    $regions = mobilenews_get_geo_regions();
    if (isset($regions[$canonical])) {
        return array(
            'name' => $canonical,
            'code' => $regions[$canonical]['code'],
            'lat' => $regions[$canonical]['lat'],
            'lng' => $regions[$canonical]['lng'],
        );
    }
    return array('name' => $canonical, 'code' => '', 'lat' => null, 'lng' => null);
}

/**
 * Keyword map (longest first) for automatic post geo classification.
 * Each entry: region keyword/name/city => array(region, city, label).
 */
function mobilenews_get_geo_keyword_map()
{
    static $keywords = null;
    if (null !== $keywords) {
        return $keywords;
    }

    $map = array();
    foreach (mobilenews_get_geo_regions() as $name => $data) {
        $key = mobilenews_normalize_region_name($name);
        if ('' !== $key) {
            $map[$key] = array('region' => $name, 'city' => false, 'label' => $name);
        }
        foreach ((array) $data['cities'] as $city) {
            $key = mobilenews_normalize_region_name($city);
            // Skip very short abbreviations (e.g. "OKI") that cause false matches.
            $length = function_exists('mb_strlen') ? mb_strlen($key, 'UTF-8') : strlen($key);
            if ($length >= 4 && !isset($map[$key])) {
                $map[$key] = array('region' => $name, 'city' => true, 'label' => $city);
            }
        }
    }

    uksort($map, function ($a, $b) {
        $la = function_exists('mb_strlen') ? mb_strlen($a, 'UTF-8') : strlen($a);
        $lb = function_exists('mb_strlen') ? mb_strlen($b, 'UTF-8') : strlen($b);
        if ($la === $lb) {
            return strcmp($a, $b);
        }
        return $lb - $la;
    });

    $keywords = $map;
    return $keywords;
}

/**
 * Scan a text chunk for region/city mentions and update score maps.
 * Matches longer keywords first and masks them so prefixes (e.g. Papua vs
 * Papua Barat) do not double-count.
 */
function mobilenews_scan_geo_text($text, $weight, &$region_scores, &$city_scores)
{
    $text = mobilenews_geo_lower(wp_strip_all_tags((string) $text));
    if ('' === trim($text)) {
        return;
    }

    foreach (mobilenews_get_geo_keyword_map() as $keyword => $meta) {
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($keyword, '/') . '(?![\p{L}\p{N}])/iu';
        $count = preg_match_all($pattern, $text);
        if (!$count) {
            continue;
        }

        $region = $meta['region'];
        if (!isset($region_scores[$region])) {
            $region_scores[$region] = 0;
        }
        $region_scores[$region] += $count * $weight;

        if (!empty($meta['city'])) {
            $label = $meta['label'];
            if (!isset($city_scores[$label])) {
                $city_scores[$label] = 0;
            }
            $city_scores[$label] += $count * $weight;
        }

        $text = preg_replace($pattern, ' ', $text);
    }
}

/**
 * Detect regions and cities mentioned in a post (title, excerpt, terms, content).
 * Weighted: title > terms > excerpt > content.
 */
function mobilenews_detect_post_geo($post_id)
{
    $post = get_post($post_id);
    if (!$post) {
        return array('regions' => array(), 'cities' => array());
    }

    $region_scores = array();
    $city_scores = array();

    mobilenews_scan_geo_text($post->post_title, 6, $region_scores, $city_scores);
    mobilenews_scan_geo_text($post->post_excerpt, 3, $region_scores, $city_scores);

    $categories = wp_get_post_categories($post_id, array('fields' => 'names'));
    $tags = wp_get_post_tags($post_id, array('fields' => 'names'));
    $terms = array_merge(is_array($categories) ? $categories : array(), is_array($tags) ? $tags : array());
    if (!empty($terms)) {
        mobilenews_scan_geo_text(implode(', ', $terms), 4, $region_scores, $city_scores);
    }

    mobilenews_scan_geo_text(strip_shortcodes($post->post_content), 1, $region_scores, $city_scores);

    arsort($region_scores);
    arsort($city_scores);

    return array(
        'regions' => array_keys($region_scores),
        'cities' => array_keys($city_scores),
    );
}

/**
 * Store auto-detected geo metadata for a post.
 * Stored even when empty so the backfill query knows the post was processed.
 */
function mobilenews_update_post_geo_meta($post_id)
{
    $post_id = (int) $post_id;
    if (!$post_id) {
        return;
    }
    if (function_exists('wp_is_post_revision') && (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id))) {
        return;
    }
    if ('post' !== get_post_type($post_id)) {
        return;
    }
    if (function_exists('mobilenews_get_option') && (!mobilenews_get_option('geo_enable', true) || !mobilenews_get_option('geo_auto_tag', true))) {
        return;
    }

    $detected = mobilenews_detect_post_geo($post_id);
    $regions = array_values($detected['regions']);
    $cities = array_slice(array_values($detected['cities']), 0, 20);

    update_post_meta($post_id, '_mobilenews_geo_regions', $regions);
    update_post_meta($post_id, '_mobilenews_geo_cities', $cities);

    if (!empty($regions)) {
        $primary = $regions[0];
        $meta = mobilenews_get_geo_region_meta($primary);
        $place = !empty($cities) ? $cities[0] : $primary;
        update_post_meta($post_id, '_mobilenews_geo_region_code', $meta['code']);
        update_post_meta($post_id, '_mobilenews_geo_place', $place);
        if (null !== $meta['lat'] && null !== $meta['lng']) {
            update_post_meta($post_id, '_mobilenews_geo_lat', $meta['lat']);
            update_post_meta($post_id, '_mobilenews_geo_lng', $meta['lng']);
        } else {
            delete_post_meta($post_id, '_mobilenews_geo_lat');
            delete_post_meta($post_id, '_mobilenews_geo_lng');
        }
    } else {
        delete_post_meta($post_id, '_mobilenews_geo_region_code');
        delete_post_meta($post_id, '_mobilenews_geo_place');
        delete_post_meta($post_id, '_mobilenews_geo_lat');
        delete_post_meta($post_id, '_mobilenews_geo_lng');
    }
}
add_action('save_post_post', 'mobilenews_update_post_geo_meta', 20);

/**
 * Backfill geo metadata for existing posts, 200 per admin request, only once.
 */
function mobilenews_maybe_backfill_geo_meta()
{
    if (!function_exists('mobilenews_get_option') || !mobilenews_get_option('geo_enable', true) || !mobilenews_get_option('geo_auto_tag', true)) {
        return;
    }
    if ('1' === (string) get_option('mobilenews_geo_meta_version', '')) {
        return;
    }

    $ids = get_posts(array(
        'post_type' => 'post',
        'post_status' => array('publish', 'future', 'draft', 'pending', 'private'),
        'posts_per_page' => 200,
        'fields' => 'ids',
        'no_found_rows' => true,
        'suppress_filters' => true,
        'meta_query' => array(
            array(
                'key' => '_mobilenews_geo_regions',
                'compare' => 'NOT EXISTS',
            ),
        ),
    ));

    if (empty($ids)) {
        update_option('mobilenews_geo_meta_version', '1');
        return;
    }

    foreach ($ids as $id) {
        mobilenews_update_post_geo_meta($id);
    }

    if (count($ids) < 200) {
        update_option('mobilenews_geo_meta_version', '1');
    }
}
add_action('admin_init', 'mobilenews_maybe_backfill_geo_meta', 30);
add_action('after_switch_theme', 'mobilenews_maybe_backfill_geo_meta');

/**
 * IP geolocation (ipwho.is) with transient caching.
 * Returns city/region/country/coordinates; never throws.
 */
function mobilenews_geolocate_ip($ip)
{
    $empty = array(
        'city' => '',
        'region' => '',
        'province' => '',
        'country_code' => '',
        'latitude' => null,
        'longitude' => null,
    );

    if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return $empty;
    }

    $cache_key = 'mobilenews_geo_loc_' . md5($ip);
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        return array_merge($empty, $cached);
    }

    $response = wp_remote_get(
        'https://ipwho.is/' . rawurlencode($ip) . '?fields=success,city,region,country_code,latitude,longitude',
        array('timeout' => 3, 'redirection' => 1)
    );

    $data_out = $empty;
    if (!is_wp_error($response) && 200 === (int) wp_remote_retrieve_response_code($response)) {
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (is_array($data) && !empty($data['success'])) {
            $city = isset($data['city']) ? sanitize_text_field($data['city']) : '';
            $region_raw = isset($data['region']) ? sanitize_text_field($data['region']) : '';
            $province = mobilenews_resolve_region($region_raw);
            if ('' === $province && '' !== $city) {
                $province = mobilenews_resolve_region($city);
            }
            $data_out = array(
                'city' => $city,
                'region' => $region_raw,
                'province' => $province,
                'country_code' => isset($data['country_code']) ? strtoupper(sanitize_text_field($data['country_code'])) : '',
                'latitude' => (isset($data['latitude']) && is_numeric($data['latitude'])) ? (float) $data['latitude'] : null,
                'longitude' => (isset($data['longitude']) && is_numeric($data['longitude'])) ? (float) $data['longitude'] : null,
            );
        }
    }

    $ttl = (!empty($data_out['country_code']) || '' !== $data_out['city']) ? 12 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS;
    set_transient($cache_key, $data_out, $ttl);
    return $data_out;
}

/**
 * Resolve the visitor's location for the current request (cached statically).
 */
function mobilenews_get_visitor_location()
{
    static $location = null;
    if (null !== $location) {
        return $location;
    }

    $location = array(
        'city' => '',
        'region' => '',
        'province' => '',
        'country_code' => '',
        'latitude' => null,
        'longitude' => null,
    );

    if (!function_exists('mobilenews_get_option') || !mobilenews_get_option('geo_enable', true)) {
        return $location;
    }

    // Server-side IP lookup shares the visitor IP with ipwho.is; require
    // Functional consent while consent gating is active.
    if (function_exists('mobilenews_visitor_has_consent_category') && !mobilenews_visitor_has_consent_category('functional')) {
        return $location;
    }

    $ip = function_exists('mobilenews_get_client_ip') ? mobilenews_get_client_ip() : '';
    if (!empty($ip)) {
        $location = mobilenews_geolocate_ip($ip);
    }

    $location = apply_filters('mobilenews_visitor_location', $location);
    return is_array($location) ? array_merge(array('city' => '', 'region' => '', 'province' => '', 'country_code' => '', 'latitude' => null, 'longitude' => null), $location) : $location;
}

/**
 * Context for the Regional News page template (region, auto-detection, paging).
 */
function mobilenews_get_regional_page_context()
{
    static $context = null;
    if (null !== $context) {
        return $context;
    }

    $context = array(
        'explicit_param' => false,
        'explicit_region' => '',
        'region' => '',
        'auto_detected' => false,
        'fallback' => false,
        'paged' => 1,
        'location' => array(),
    );

    if (isset($_GET['rpage'])) {
        $context['paged'] = max(1, absint(wp_unslash($_GET['rpage'])));
    }

    if (isset($_GET['region'])) {
        $context['explicit_param'] = true;
        $raw = is_string($_GET['region']) ? sanitize_text_field(wp_unslash($_GET['region'])) : '';
        $resolved = mobilenews_resolve_region_or_custom($raw);
        $context['region'] = $resolved;
        $context['explicit_region'] = $resolved;
        return $context;
    }

    $enabled = function_exists('mobilenews_get_option') ? (bool) mobilenews_get_option('geo_enable', true) : true;
    $auto_detect = function_exists('mobilenews_get_option') ? (bool) mobilenews_get_option('geo_auto_detect', true) : true;
    if ($enabled) {
        $default_region = mobilenews_get_option('geo_default_region', '');
        if (!empty($default_region)) {
            $resolved_default = mobilenews_resolve_region_or_custom($default_region);
            if ('' !== $resolved_default) {
                $context['region'] = $resolved_default;
                $context['fallback'] = true;
            }
        }

        if ($auto_detect) {
            $location = mobilenews_get_visitor_location();
            $context['location'] = $location;

            $detected = '';
            if (!empty($location['province'])) {
                $detected = $location['province'];
            } elseif (!empty($location['region'])) {
                $detected = mobilenews_resolve_region($location['region']);
            }
            if ('' === $detected && !empty($location['city'])) {
                $detected = mobilenews_resolve_region($location['city']);
            }

            if ('' !== $detected) {
                $resolved = mobilenews_resolve_region_or_custom($detected);
                if ('' !== $resolved) {
                    $context['region'] = $resolved;
                    $context['auto_detected'] = true;
                    $context['fallback'] = false;
                }
            }
        }
    }

    return $context;
}

/**
 * Query regional posts with graceful fallbacks.
 * Returns array('query' => WP_Query, 'is_fallback' => bool, 'used_tax_fallback' => bool, 'region' => string).
 */
function mobilenews_query_regional_posts($region, $paged = 1)
{
    $region = mobilenews_resolve_region_or_custom($region);
    $paged = max(1, (int) $paged);
    $per_page = max(1, absint(mobilenews_get_option('geo_regional_posts_per_page', 10)));

    $base_args = array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'ignore_sticky_posts' => true,
        'posts_per_page' => $per_page,
        'paged' => $paged,
    );

    if ('' === $region) {
        return array(
            'query' => new WP_Query($base_args),
            'is_fallback' => false,
            'used_tax_fallback' => false,
            'region' => '',
        );
    }

    $auto_tag = (bool) mobilenews_get_option('geo_auto_tag', true);
    $meta_query = null;

    if ($auto_tag) {
        $args = $base_args;
        $args['meta_query'] = array(
            array(
                'key' => '_mobilenews_geo_regions',
                'value' => '"' . $region . '"',
                'compare' => 'LIKE',
            ),
        );
        $meta_query = new WP_Query($args);
        if ($meta_query->have_posts()) {
            return array(
                'query' => $meta_query,
                'is_fallback' => false,
                'used_tax_fallback' => false,
                'region' => $region,
            );
        }
    }

    // Tag/category fallback (also used when auto-tagging is disabled).
    $tax_args = $base_args;
    $tax_args['tax_query'] = array(
        'relation' => 'OR',
        array('taxonomy' => 'post_tag', 'field' => 'name', 'terms' => $region),
        array('taxonomy' => 'post_tag', 'field' => 'slug', 'terms' => sanitize_title($region)),
        array('taxonomy' => 'category', 'field' => 'name', 'terms' => $region),
        array('taxonomy' => 'category', 'field' => 'slug', 'terms' => sanitize_title($region)),
    );
    $tax_query = new WP_Query($tax_args);
    if ($tax_query->have_posts()) {
        return array(
            'query' => $tax_query,
            'is_fallback' => false,
            'used_tax_fallback' => true,
            'region' => $region,
        );
    }

    // No posts on a >1 page: return empty query instead of national fallback.
    if ($paged > 1) {
        return array(
            'query' => $meta_query ? $meta_query : $tax_query,
            'is_fallback' => false,
            'used_tax_fallback' => false,
            'region' => $region,
        );
    }

    return array(
        'query' => new WP_Query($base_args),
        'is_fallback' => true,
        'used_tax_fallback' => false,
        'region' => $region,
    );
}

/**
 * Build a Regional News page URL preserving the region and page number.
 *
 * @param string $region Selected region name (optional).
 * @param int    $paged  Page number (1 = base URL).
 * @return string
 */
function mobilenews_get_regional_page_url($region = '', $paged = 1)
{
    $base = get_permalink();
    if (!$base || is_wp_error($base)) {
        $base = home_url('/');
    }

    $args = array();
    $region = trim((string) $region);
    if ('' !== $region) {
        $args['region'] = $region;
    }
    $paged = max(1, (int) $paged);
    if ($paged > 1) {
        $args['rpage'] = $paged;
    }

    return empty($args) ? $base : add_query_arg($args, $base);
}

/**
 * Resolved Regional News template data (cached per request) shared by the
 * template and SEO output so the regional query only runs once.
 *
 * @return array
 */
function mobilenews_get_regional_page_data()
{
    static $data = null;
    if (null !== $data) {
        return $data;
    }

    $context = function_exists('mobilenews_get_regional_page_context')
        ? mobilenews_get_regional_page_context()
        : array('region' => '', 'auto_detected' => false, 'explicit_param' => false, 'paged' => 1);

    $selected_region = isset($context['region']) ? (string) $context['region'] : '';
    $auto_detected = !empty($context['auto_detected']);
    $explicit_param = !empty($context['explicit_param']);
    $paged = max(1, isset($context['paged']) ? (int) $context['paged'] : 1);
    $per_page = max(1, min(30, absint(mobilenews_get_option('geo_regional_posts_per_page', 10))));

    $is_fallback = false;
    $used_tax_fallback = false;
    $generic_fallback = false;

    if ('' !== $selected_region && function_exists('mobilenews_query_regional_posts')) {
        $result = mobilenews_query_regional_posts($selected_region, $paged);
        $query = $result['query'];
        $is_fallback = !empty($result['is_fallback']);
        $used_tax_fallback = !empty($result['used_tax_fallback']);
    } else {
        $query = new WP_Query(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => $per_page,
            'paged' => $paged,
            'ignore_sticky_posts' => true,
            'category_name' => 'regional',
        ));
        if (!$query->have_posts() && $paged <= 1) {
            $generic_fallback = true;
            $query = new WP_Query(array(
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => $per_page,
                'paged' => 1,
                'ignore_sticky_posts' => true,
            ));
        }
    }

    $max_pages = max(1, (int) $query->max_num_pages);
    $has_posts = !empty($query->posts) && (int) $query->post_count > 0;
    $out_of_range = ($paged > 1) && (!$has_posts || $paged > $max_pages);

    $noindex = false;
    if ($explicit_param && '' === $selected_region) {
        $noindex = true;
    }
    if ('' !== $selected_region && $is_fallback) {
        $noindex = true;
    }
    if ($generic_fallback) {
        $noindex = true;
    }
    if ($out_of_range || !$has_posts) {
        $noindex = true;
    }

    $data = array(
        'context' => $context,
        'region' => $selected_region,
        'auto_detected' => $auto_detected,
        'explicit_param' => $explicit_param,
        'paged' => $paged,
        'per_page' => $per_page,
        'query' => $query,
        'is_fallback' => $is_fallback,
        'used_tax_fallback' => $used_tax_fallback,
        'generic_fallback' => $generic_fallback,
        'max_pages' => $max_pages,
        'has_posts' => $has_posts,
        'out_of_range' => $out_of_range,
        'noindex' => $noindex,
    );

    return $data;
}

/**
 * Query local news for a city (tiered: city -> region -> national fallback).
 */
function mobilenews_query_local_posts($city, $limit = 4)
{
    $limit = max(1, (int) $limit);
    $city = sanitize_text_field((string) $city);
    $region = '' !== $city ? mobilenews_resolve_region($city) : '';
    $auto_tag = (bool) mobilenews_get_option('geo_auto_tag', true);

    $base = array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'ignore_sticky_posts' => true,
        'posts_per_page' => $limit,
        'no_found_rows' => true,
    );

    if ('' !== $city) {
        if ($auto_tag) {
            $args = $base;
            $args['meta_query'] = array(
                'relation' => 'OR',
                array('key' => '_mobilenews_geo_cities', 'value' => '"' . $city . '"', 'compare' => 'LIKE'),
                array('key' => '_mobilenews_geo_place', 'value' => $city, 'compare' => 'LIKE'),
            );
            $query = new WP_Query($args);
            if ($query->have_posts()) {
                return array('query' => $query, 'is_fallback' => false, 'matched' => 'city', 'city' => $city, 'region' => $region);
            }
        }

        $args = $base;
        $args['tax_query'] = array(
            'relation' => 'OR',
            array('taxonomy' => 'post_tag', 'field' => 'name', 'terms' => $city),
            array('taxonomy' => 'post_tag', 'field' => 'slug', 'terms' => sanitize_title($city)),
            array('taxonomy' => 'category', 'field' => 'name', 'terms' => $city),
            array('taxonomy' => 'category', 'field' => 'slug', 'terms' => sanitize_title($city)),
        );
        $query = new WP_Query($args);
        if ($query->have_posts()) {
            return array('query' => $query, 'is_fallback' => false, 'matched' => 'city', 'city' => $city, 'region' => $region);
        }
    }

    if ('' !== $region && $region !== $city) {
        if ($auto_tag) {
            $args = $base;
            $args['meta_query'] = array(
                array('key' => '_mobilenews_geo_regions', 'value' => '"' . $region . '"', 'compare' => 'LIKE'),
            );
            $query = new WP_Query($args);
            if ($query->have_posts()) {
                return array('query' => $query, 'is_fallback' => false, 'matched' => 'region', 'city' => $city, 'region' => $region);
            }
        }

        $args = $base;
        $args['tax_query'] = array(
            'relation' => 'OR',
            array('taxonomy' => 'post_tag', 'field' => 'name', 'terms' => $region),
            array('taxonomy' => 'post_tag', 'field' => 'slug', 'terms' => sanitize_title($region)),
            array('taxonomy' => 'category', 'field' => 'name', 'terms' => $region),
            array('taxonomy' => 'category', 'field' => 'slug', 'terms' => sanitize_title($region)),
        );
        $query = new WP_Query($args);
        if ($query->have_posts()) {
            return array('query' => $query, 'is_fallback' => false, 'matched' => 'region', 'city' => $city, 'region' => $region);
        }
    }

    return array(
        'query' => new WP_Query($base),
        'is_fallback' => true,
        'matched' => 'national',
        'city' => $city,
        'region' => $region,
    );
}

/**
 * Schema.org Place for a province/region (used in CollectionPage/NewsArticle).
 */
function mobilenews_get_region_geo_schema($region)
{
    $canonical = mobilenews_resolve_region($region);
    if ('' === $canonical) {
        $canonical = trim((string) $region);
    }
    if ('' === $canonical) {
        return array();
    }

    $meta = mobilenews_get_geo_region_meta($canonical);
    $place = array(
        '@type' => 'Place',
        'name' => $canonical,
        'address' => array(
            '@type' => 'PostalAddress',
            'addressRegion' => $canonical,
            'addressCountry' => 'ID',
        ),
    );

    if (!empty($meta['code'])) {
        $place['identifier'] = $meta['code'];
    }
    if (null !== $meta['lat'] && null !== $meta['lng']) {
        $place['geo'] = array(
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $meta['lat'],
            'longitude' => (float) $meta['lng'],
        );
    }

    return $place;
}

/**
 * Schema.org Place for a post's auto-detected location.
 */
function mobilenews_get_post_geo_schema($post_id)
{
    $regions = get_post_meta($post_id, '_mobilenews_geo_regions', true);
    if (empty($regions) || !is_array($regions)) {
        return array();
    }

    $region = (string) $regions[0];
    if ('' === $region) {
        return array();
    }

    $place_name = (string) get_post_meta($post_id, '_mobilenews_geo_place', true);
    if ('' === $place_name) {
        $place_name = $region;
    }

    $schema = array(
        '@type' => 'Place',
        'name' => $place_name,
        'address' => array(
            '@type' => 'PostalAddress',
            'addressLocality' => $place_name,
            'addressRegion' => $region,
            'addressCountry' => 'ID',
        ),
    );

    $lat = get_post_meta($post_id, '_mobilenews_geo_lat', true);
    $lng = get_post_meta($post_id, '_mobilenews_geo_lng', true);
    if (is_numeric($lat) && is_numeric($lng)) {
        $schema['geo'] = array(
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $lat,
            'longitude' => (float) $lng,
        );
    }

    $contained = mobilenews_get_region_geo_schema($region);
    if (!empty($contained)) {
        $schema['containedInPlace'] = $contained;
    }

    return $schema;
}

/**
 * Output geo meta tags in <head> for posts and the Regional News page.
 */
function mobilenews_geo_meta_tags()
{
    if (!function_exists('mobilenews_get_option') || !mobilenews_get_option('geo_enable', true)) {
        return;
    }

    $region = '';
    $place = '';
    $code = '';
    $lat = '';
    $lng = '';

    if (is_singular('post')) {
        $post_id = get_queried_object_id();
        $regions = get_post_meta($post_id, '_mobilenews_geo_regions', true);
        if (empty($regions) || !is_array($regions)) {
            return;
        }
        $region = (string) $regions[0];
        $place = (string) get_post_meta($post_id, '_mobilenews_geo_place', true);
        $code = (string) get_post_meta($post_id, '_mobilenews_geo_region_code', true);
        $lat = get_post_meta($post_id, '_mobilenews_geo_lat', true);
        $lng = get_post_meta($post_id, '_mobilenews_geo_lng', true);
        if ('' === $place) {
            $place = $region;
        }
    } elseif (is_page_template('page-regional.php')) {
        $context = mobilenews_get_regional_page_context();
        $region = isset($context['region']) ? (string) $context['region'] : '';
        if ('' === $region) {
            return;
        }
        $meta = mobilenews_get_geo_region_meta($region);
        $place = $region;
        $code = $meta['code'];
        $lat = $meta['lat'];
        $lng = $meta['lng'];
    } else {
        return;
    }

    if ('' === $region) {
        return;
    }

    $placename = $place;
    if ('' !== $place && $place !== $region) {
        $placename = $place . ', ' . $region;
    }

    echo "\n    <!-- Geo Meta Tags -->\n";
    if ('' !== $code) {
        echo '    <meta name="geo.region" content="' . esc_attr($code) . '">' . "\n";
    }
    echo '    <meta name="geo.placename" content="' . esc_attr($placename) . '">' . "\n";
    if (is_numeric($lat) && is_numeric($lng)) {
        $lat_f = (float) $lat;
        $lng_f = (float) $lng;
        echo '    <meta name="geo.position" content="' . esc_attr($lat_f . ';' . $lng_f) . '">' . "\n";
        echo '    <meta name="ICBM" content="' . esc_attr($lat_f . ', ' . $lng_f) . '">' . "\n";
    }
    echo '    <meta name="geo.country" content="ID">' . "\n";
}
add_action('wp_head', 'mobilenews_geo_meta_tags', 3);

/**
 * AJAX: resolve the visitor's canonical province (used by the "Detect location" button).
 */
function mobilenews_ajax_detect_geo_region()
{
    check_ajax_referer('mobilenews_nonce', 'nonce');

    if (function_exists('mobilenews_get_option') && !mobilenews_get_option('geo_enable', true)) {
        wp_send_json_error(array('message' => 'Geo targeting is disabled.'), 400);
    }

    if (function_exists('mobilenews_visitor_has_consent_category') && !mobilenews_visitor_has_consent_category('functional')) {
        wp_send_json_error(array('message' => __('Location detection requires Functional cookie consent.', 'mobilenews'), 'code' => 'consent_required'), 403);
    }

    $location = mobilenews_get_visitor_location();
    $province = isset($location['province']) ? (string) $location['province'] : '';

    if ('' === $province || !mobilenews_resolve_region_or_custom($province)) {
        $province = '';
    }

    wp_send_json_success(array(
        'city' => isset($location['city']) ? (string) $location['city'] : '',
        'region' => $province,
        'country_code' => isset($location['country_code']) ? (string) $location['country_code'] : '',
        'latitude' => isset($location['latitude']) ? $location['latitude'] : null,
        'longitude' => isset($location['longitude']) ? $location['longitude'] : null,
    ));
}
add_action('wp_ajax_mobilenews_detect_geo', 'mobilenews_ajax_detect_geo_region');
add_action('wp_ajax_nopriv_mobilenews_detect_geo', 'mobilenews_ajax_detect_geo_region');
