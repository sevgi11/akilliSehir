<?php
/**
 * Naive Bayes Metin Sınıflandırıcı
 * Belediye şikayetlerini otomatik kategorilendirme
 * 
 * Türkçe metin ön işleme, Laplace düzgünleştirme ve log olasılık hesaplama kullanır.
 * 
 * Kullanım:
 *   $classifier = new MLClassifier();
 *   $result = $classifier->classify('sokakta su borusu patladı');
 *   echo $result['category'];    // 'Su ve Kanalizasyon'
 *   echo $result['confidence'];  // 0.82
 */
class MLClassifier {
    /** @var array Desteklenen kategoriler */
    private $categories = [
        'Su ve Kanalizasyon',
        'Ulaşım',
        'Park ve Bahçeler',
        'Temizlik',
        'Zabıta',
        'Altyapı',
        'Diğer'
    ];

    /** @var array Kategori bazlı kelime frekansları */
    private $wordFrequencies = [];

    /** @var array Kategori ön olasılıkları (prior) */
    private $categoryPriors = [];

    /** @var array Tüm kelime dağarcığı */
    private $vocabulary = [];

    /** @var array Her kategorideki toplam kelime sayısı */
    private $categoryCounts = [];

    /** @var array Türkçe etkisiz kelimeler (stop words) */
    private $stopWords = [
        'bir', 'bu', 'şu', 've', 'ile', 'için', 'da', 'de', 'mi', 'mu',
        'mı', 'mü', 'ama', 'fakat', 'çok', 'daha', 'en', 'her', 'ben',
        'sen', 'biz', 'siz', 'var', 'yok', 'olan', 'olarak', 'gibi',
        'kadar', 'sonra', 'önce', 'zaman', 'ne', 'ki', 'ya', 'hem',
        'ise', 'bile', 'artık', 'hep', 'hiç', 'nasıl', 'neden', 'nerede',
        'hangi', 'kendi', 'bana', 'sana', 'ona', 'bunu', 'şunu', 'onu',
        'çünkü', 'hala', 'henüz', 'sadece', 'ancak', 'yine', 'böyle'
    ];

    public function __construct() {
        $this->loadTrainingData();
    }

    /**
     * Önceden hazırlanmış eğitim verilerini yükle
     * Her kategori için İskenderun belediyesine özgü örnek cümleler
     */
    private function loadTrainingData() {
        // Kategori bazlı eğitim cümleleri
        $trainingData = [
            'Su ve Kanalizasyon' => [
                'sular kesildi mahallede su yok',
                'su basması var bodrum kat su doldu',
                'kanalizasyon tıkandı sokağa akıyor',
                'su faturası çok yüksek geldi',
                'pis su akıyor sokağa lağım suyu',
                'su borusu patladı cadde su içinde',
                'su kesintisi ne zaman bitecek saattir su yok',
                'evime su gelmiyor musluktan su akmıyor',
                'sokağa lağım akıyor kötü kokuyor pis',
                'fosseptik dolmuş taşıyor çevre kokuyor',
                'içme suyu kirli bulanık su geliyor',
                'su şebekesi arızalı basınç düşük',
                'kanalizasyon kapağı kırık tehlikeli',
                'yağmur suyu tahliye edilemiyor birikme var',
                'su sayacı arızalı değiştirilmesi gerekiyor'
            ],
            'Ulaşım' => [
                'otobüs geç kaldı yarım saat bekliyorum',
                'durak eksik mahallede durak yok',
                'kaldırım bozuk yürümek zor engelli geçemiyor',
                'trafik ışığı bozuk yanmıyor tehlikeli',
                'otobüs saatleri düzensiz sefer az',
                'yol çukur araçlar zarar görüyor',
                'otobüs gelmiyor sefer yapılmıyor',
                'toplu taşıma yetersiz aktarma çok',
                'sefer saatleri değişti mi yeni tarife',
                'hat güzergahı değişmeli mahalleme uğramıyor',
                'otobüs çok kalabalık binemiyoruz',
                'minibüs şoförü hızlı kullanıyor tehlike',
                'dolmuş güzergahı uzun direkt hat lazım',
                'yaya geçidi işareti yok tehlikeli kavşak',
                'bisiklet yolu yapılmalı güvenli ulaşım'
            ],
            'Park ve Bahçeler' => [
                'park bakımsız çimenler kurumuş',
                'ağaç kırıldı devrildi yola düştü',
                'çim biçilmemiş otlar çok uzamış',
                'çocuk parkı bozuk salıncak kırık tehlikeli',
                'bank kırık oturacak yer yok parkta',
                'oyun alanı tehlikeli çocuklar için riskli',
                'yeşil alan yetersiz mahallede park yok',
                'ağaç dikilmeli gölge yok güneş vuruyor',
                'parkta aydınlatma yok gece karanlık',
                'bahçe sulama sistemi bozuk çiçekler kuruyor',
                'park çeşmesi bozuk su akmıyor',
                'piknik alanı kirli çöp dolu',
                'spor aletleri kırık parkta egzersiz yapılamıyor',
                'ağaç budama gerekli dallar sarkmış',
                'parkta başıboş hayvan var güvenlik sorunu'
            ],
            'Temizlik' => [
                'çöpler toplanmıyor günlerdir birikim var',
                'sokak pis temizlik yapılmıyor',
                'konteyner dolu taşıyor çöp yere dökülüyor',
                'çöp kokusu dayanılmaz koku geliyor',
                'sokak süpürülmüyor yaprak birikmiş',
                'moloz dökülmüş kaldırıma inşaat atığı',
                'atık toplama düzensiz geri dönüşüm',
                'geri dönüşüm kutusu eksik mahallede yok',
                'hayvan leşi var sokakta koku yapıyor',
                'cadde yıkanmıyor toz toprak içinde',
                'çöp konteyneri kırık kapağı yok',
                'market önü kirli atık bırakılmış',
                'inşaat molozları kaldırılmamış yol kapanmış',
                'pazar yeri temizlenmiyor sebze meyve artığı',
                'sokak köpekleri çöp dağıtıyor dağınık'
            ],
            'Zabıta' => [
                'gürültü var gece rahatsız ediyor',
                'seyyar satıcı kaldırımı kapatmış',
                'kaldırım işgali dükkan malzeme koymuş',
                'kaçak yapı izinsiz inşaat yapılıyor',
                'izinsiz tabela reklam panosu konmuş',
                'meyhane gürültüsü gece müzik sesi',
                'sokak hayvanı saldırısı köpek ısırdı',
                'dilenci rahatsızlığı para istiyor sürekli',
                'işyeri denetim gerekiyor hijyen sorunu',
                'inşaat gürültüsü hafta sonu çalışıyor',
                'kaldırımda araç park ediyor geçilemiyor',
                'izinsiz kazı yapılıyor sokakta',
                'gıda satış denetimi yapılmalı sağlıksız',
                'apartman önüne masa sandalye konmuş işgal',
                'düğün salonu gürültü yapıyor geceleri'
            ],
            'Altyapı' => [
                'sokak lambası yanmıyor karanlık tehlikeli',
                'asfalt bozuk çukurlar oluşmuş araç zarar',
                'kaldırım çökmüş yürümek tehlikeli',
                'elektrik direği eğilmiş düşme riski var',
                'yağmur suyu birikmesi gölet oluşuyor',
                'internet altyapısı yetersiz bağlantı yok',
                'doğalgaz kaçağı koku geliyor tehlike',
                'mazgal tıkanmış su tahliye edilemiyor',
                'yol çizgileri silinmiş görünmüyor',
                'köprü hasarlı çatlak var güvenlik riski',
                'aydınlatma direği devrilmiş yola düşmüş',
                'tretuvar taşları kırık düşme tehlikesi',
                'sokak tabelası eksik yön bulunamıyor',
                'alt geçit karanlık aydınlatma yok',
                'yol kenarı bariyeri kırık koruma yok'
            ],
            'Diğer' => [
                'belediye ne zaman açık çalışma saatleri',
                'evrak başvurusu nasıl yapılır belge lazım',
                'vergi borcu sorgulama ödeme yapacağım',
                'imar durumu sorgulamak istiyorum arsa',
                'ruhsat başvurusu işyeri açma belgesi',
                'nikah randevusu almak istiyorum evlilik',
                'cenaze hizmeti defin işlemi',
                'emlak vergisi ödeme borç sorgulama',
                'belediye başkanı ile görüşme randevu',
                'sosyal yardım başvurusu ihtiyaç desteği',
                'kent rehberi harita bilgi istiyorum',
                'etkinlik takvimi konser festival ne zaman'
            ]
        ];

        // Eğitim verilerinden kelime frekanslarını hesapla
        $totalSamples = 0;
        $categorySampleCounts = [];

        foreach ($trainingData as $category => $sentences) {
            $this->wordFrequencies[$category] = [];
            $this->categoryCounts[$category] = 0;
            $categorySampleCounts[$category] = count($sentences);
            $totalSamples += count($sentences);

            foreach ($sentences as $sentence) {
                $tokens = $this->tokenize($sentence);
                foreach ($tokens as $token) {
                    // Kelimeyi kelime dağarcığına ekle
                    if (!in_array($token, $this->vocabulary)) {
                        $this->vocabulary[] = $token;
                    }

                    // Kategori bazlı kelime frekansını artır
                    if (!isset($this->wordFrequencies[$category][$token])) {
                        $this->wordFrequencies[$category][$token] = 0;
                    }
                    $this->wordFrequencies[$category][$token]++;
                    $this->categoryCounts[$category]++;
                }
            }
        }

        // Kategori ön olasılıklarını hesapla (prior probabilities)
        foreach ($categorySampleCounts as $category => $count) {
            $this->categoryPriors[$category] = $count / $totalSamples;
        }
    }

    /**
     * Türkçe metin ön işleme (tokenization)
     * 1. Küçük harfe dönüştür (UTF-8)
     * 2. Noktalama işaretlerini kaldır
     * 3. Boşluklardan böl
     * 4. Etkisiz kelimeleri çıkar
     * 5. 2 karakterden kısa kelimeleri çıkar
     * 
     * @param string $text Giriş metni
     * @return array Temizlenmiş kelime listesi
     */
    private function tokenize($text) {
        // 1. Küçük harfe dönüştür (Türkçe UTF-8 desteği)
        $text = mb_strtolower($text, 'UTF-8');

        // 2. Noktalama işaretlerini ve özel karakterleri kaldır
        // Türkçe harfleri ve rakamları koru
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);

        // 3. Birden fazla boşluğu teke indir ve böl
        $text = preg_replace('/\s+/', ' ', trim($text));
        $words = explode(' ', $text);

        // 4 & 5. Etkisiz kelimeleri ve kısa kelimeleri çıkar
        $tokens = [];
        foreach ($words as $word) {
            $word = trim($word);
            if (mb_strlen($word, 'UTF-8') < 2) {
                continue; // 2 karakterden kısa kelimeleri atla
            }
            if (in_array($word, $this->stopWords)) {
                continue; // Etkisiz kelimeleri atla
            }
            $tokens[] = $word;
        }

        return $tokens;
    }

    /**
     * Metni sınıflandır (Naive Bayes)
     * Laplace düzgünleştirme ile log olasılık hesaplama kullanır.
     * 
     * @param string $text Sınıflandırılacak metin
     * @return array ['category' => string, 'confidence' => float, 'scores' => array]
     */
    public function classify($text) {
        $tokens = $this->tokenize($text);
        $vocabSize = count($this->vocabulary);

        // Hiç token yoksa Diğer kategorisine ata
        if (count($tokens) === 0) {
            return [
                'category' => 'Diğer',
                'confidence' => 0.0,
                'scores' => array_fill_keys($this->categories, 0.0)
            ];
        }

        $logScores = [];

        // Her kategori için log olasılığı hesapla
        foreach ($this->categories as $category) {
            // Log prior olasılık
            $logProb = log($this->categoryPriors[$category]);

            // Her kelime için koşullu olasılığı hesapla (Laplace düzgünleştirme)
            $totalWordsInCategory = $this->categoryCounts[$category];

            foreach ($tokens as $token) {
                $wordCount = isset($this->wordFrequencies[$category][$token])
                    ? $this->wordFrequencies[$category][$token]
                    : 0;

                // Laplace düzgünleştirme: (count + 1) / (total + |V|)
                $logProb += log(($wordCount + 1) / ($totalWordsInCategory + $vocabSize));
            }

            $logScores[$category] = $logProb;
        }

        // Log olasılıkları normalize et (log-sum-exp trick ile taşmayı önle)
        $maxLogScore = max($logScores);
        $sumExp = 0.0;
        foreach ($logScores as $score) {
            $sumExp += exp($score - $maxLogScore);
        }
        $logSumExp = $maxLogScore + log($sumExp);

        // Normalize edilmiş olasılıkları hesapla
        $normalizedScores = [];
        foreach ($logScores as $category => $logScore) {
            $normalizedScores[$category] = round(exp($logScore - $logSumExp), 4);
        }

        // Azalan sıraya göre sırala
        arsort($normalizedScores);

        // En yüksek skorlu kategoriyi bul
        $bestCategory = array_key_first($normalizedScores);
        $confidence = $normalizedScores[$bestCategory];

        return [
            'category' => $bestCategory,
            'confidence' => round($confidence, 4),
            'scores' => $normalizedScores
        ];
    }
}
