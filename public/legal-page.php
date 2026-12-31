<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$app = require dirname(__DIR__) . '/config/app.php';
$page = basename($_SERVER['SCRIPT_NAME'] ?? 'terms.php') === 'privacy.php' ? 'privacy' : 'terms';

$baseUrl = rtrim((string) ($app['public_base_url'] ?? ''), '/');
$canonicalUrl = $baseUrl !== '' ? $baseUrl . '/' . $page . '.php' : '';
$ogImageUrl = $baseUrl !== '' ? $baseUrl . '/assets/images/og-image.svg' : '';

$content = [
'sq' => [
'terms' => [
'title' => 'Kushtet e Shërbimit',
'intro' => 'Këto kushte përshkruajnë rregullat bazë për përdorimin e QMenuFy, një platformë për krijimin dhe shfaqjen e menuve digjitale të restoranteve.',
'sections' => [
['1. Shërbimi', 'QMenuFy ofron menaxhimin e llogarive të restoranteve dhe funksionalitetin e menuve digjitale publike, duke përfshirë kategoritë, produktet, përkthimet dhe qasjen përmes kodeve QR. QMenuFy është një platformë për menu digjitale. Ajo nuk ofron përgatitje ushqimi, dërgesa, rezervime tavolinash, përpunim pagesash ose porosi online përmes menusë.'],
['2. Llogaritë', 'Llogaritë e restoranteve krijohen nga administratori i platformës QMenuFy. Regjistrimi publik nuk është i disponueshëm. Përdoruesit duhet të japin informacione të sakta dhe t’i mbajnë të sigurta të dhënat e hyrjes.'],
['3. Përgjegjësitë e restorantit', 'Restoranti duhet të japë informacione të sakta për restorantin dhe menunë, të sigurojë të drejtën për përdorimin e teksteve dhe fotografive të ngarkuara, të ruajë konfidencialitetin e kredencialeve, të publikojë përmbajtje të ligjshme dhe të përditësojë çmimet, përshkrimet dhe kontaktet e vjetruara.'],
['4. Menutë publike dhe kodet QR', 'Menutë publike hapen përmes lidhjeve unike të restoranteve dhe kodeve QR. Përdoruesit e restorantit mund të shkarkojnë kodin QR të caktuar, por nuk mund të krijojnë ose zëvendësojnë kode QR përmes panelit të restorantit. Restoranti është përgjegjës për saktësinë e informacionit të publikuar.'],
['5. Përdorimi i pranueshëm', 'Ndalohet përpjekja për të hyrë në llogarinë ose të dhënat e një restoranti tjetër, ndërhyrja në sigurinë e platformës, ngarkimi i përmbajtjes së paligjshme ose përdorimi i shërbimit në mënyrë që pengon funksionimin e tij.'],
['6. Disponueshmëria dhe ndryshimet', 'QMenuFy mund të përditësojë, mirëmbajë, modifikojë ose kufizojë përkohësisht pjesë të shërbimit kur kjo është e nevojshme për sigurinë, mirëmbajtjen ose funksionimin. Disponueshmëria e pandërprerë nuk garantohet.'],
['7. Pezullimi dhe përfundimi', 'Qasja e restorantit mund të pezullohet ose përfundohet kur është e nevojshme për të mbrojtur platformën, për të trajtuar keqpërdorimin, për t’iu përgjigjur shqetësimeve të sigurisë ose për të respektuar kërkesat ligjore.'],
['8. Përmbajtja dhe përgjegjësia', 'Përdoruesit e restorantit mbeten përgjegjës për përmbajtjen dhe informacionin që dorëzojnë. QMenuFy nuk garanton saktësinë e çmimeve, përshkrimeve, disponueshmërisë ose informacioneve të tjera të menusë të dhëna nga restoranti.'],
['9. Kufizimi i përgjegjësisë', 'Në masën e lejuar nga ligji në fuqi, QMenuFy nuk mban përgjegjësi për humbjet që vijnë nga përmbajtja e pasaktë e restorantit, infrastruktura e palëve të treta që nuk është e disponueshme ose keqpërdorimi i kredencialeve nga mbajtësi i llogarisë. Asgjë në këto kushte nuk përjashton të drejta ose përgjegjësi që nuk mund të përjashtohen ligjërisht.'],
['10. Ndryshimet e kushteve', 'Këto kushte mund të përditësohen me zhvillimin e shërbimit. Versioni më i fundit do të publikohet në këtë faqe së bashku me datën e përditësimit.'],
],
],
'privacy' => [
'title' => 'Politika e Privatësisë',
'intro' => 'Kjo politikë shpjegon se si QMenuFy trajton informacionin gjatë përdorimit të platformës nga përfaqësuesit e restoranteve dhe gjatë shikimit të menuve publike nga vizitorët.',
'sections' => [
['1. Informacioni që trajtojmë', 'Në varësi të përdorimit të platformës, informacioni mund të përfshijë emrat e llogarive, adresat e emailit, hash-et e fjalëkalimeve, emrat e restoranteve, përshkrimet e menuve, kontaktet, adresat, informacionet e produkteve dhe preferencat gjuhësore. Mund të përpunohen edhe të dhëna teknike të nevojshme për funksionimin dhe mbrojtjen e platformës, si të dhënat e sesionit, ngjarjet e sigurisë dhe regjistrat e serverit.'],
['2. Si përdoret informacioni', 'Informacioni përdoret për të ofruar llogaritë dhe panelin e restorantit, për të shfaqur menutë dhe përkthimet, për të ruajtur sigurinë dhe parandaluar qasjen e paautorizuar, për t’iu përgjigjur kërkesave për mbështetje dhe për të mirëmbajtur e përmirësuar funksionalitetin e platformës.'],
['3. Fjalëkalimet dhe siguria e llogarisë', 'Fjalëkalimet ruhen si hash-e dhe jo si fjalëkalime të lexueshme. Përdoruesit duhet t’i mbajnë të fshehta kredencialet dhe të njoftojnë mbështetjen nëse dyshojnë për qasje të paautorizuar.'],
['4. Informacioni publik i restorantit', 'Emrat, përshkrimet, adresat, kontaktet, kategoritë dhe produktet e restoranteve mund të shfaqen në menutë publike. Restoranti është përgjegjës për saktësinë dhe përshtatshmërinë e informacionit që publikon.'],
['5. Ndarja e informacionit', 'QMenuFy nuk i bën publike përmes menusë të dhënat e llogarisë që nuk janë menduar për shfaqje publike. Informacioni mund të trajtohet nga ofruesit e hostimit ose infrastrukturës kur kjo është e nevojshme për funksionimin e shërbimit, ose të zbulohet kur kërkohet nga ligji në fuqi.'],
['6. Ruajtja e të dhënave', 'Informacioni mund të ruhet për aq kohë sa është e nevojshme për ofrimin e shërbimit, mbajtjen e të dhënave të llogarisë, sigurinë e platformës dhe përmbushjen e detyrimeve ligjore. Afatet varen nga lloji i informacionit dhe nevojat operacionale.'],
['7. Kërkesat tuaja', 'Për pyetje ose kërkesa lidhur me informacionin e llogarisë, kontaktoni mbështetjen e QMenuFy. Para veprimit mund të kërkohet verifikimi i identitetit.'],
['8. Ndryshimet e politikës', 'Kjo politikë mund të përditësohet kur ndryshon platforma ose mënyra e trajtimit të të dhënave. Versioni më i fundit do të publikohet në këtë faqe me datën përkatëse.'],
],
],
],
'en' => [
'terms' => [
'title' => 'Terms of Service',
'intro' => 'These Terms of Service describe the basic conditions for using QMenuFy, a platform for creating and displaying digital restaurant menus.',
'sections' => [
['1. The Service', 'QMenuFy provides restaurant account management and public digital menu functionality, including categories, products, translations and QR-code access. QMenuFy is a digital menu platform. It does not provide food preparation, delivery, table reservations, payment processing or online ordering through the menu.'],
['2. Accounts', 'Restaurant accounts are created by a QMenuFy platform administrator. Public self-registration is not provided. Account holders must provide accurate information and keep their login credentials secure.'],
['3. Restaurant Responsibilities', 'Restaurants must provide accurate restaurant and menu information, ensure they have the right to use uploaded text and images, keep account credentials confidential, ensure public menu content is lawful and update outdated prices, descriptions and contact details.'],
['4. Public Menus and QR Codes', 'Public menus are accessible through restaurant-specific links and QR codes. Restaurant account holders may download an assigned QR code but cannot create or replace platform QR codes through the restaurant dashboard. Restaurants are responsible for checking that published menu information is correct.'],
['5. Acceptable Use', 'Users must not attempt to access another restaurant account or data, interfere with platform security, upload unlawful content or use the service in a way that disrupts its operation.'],
['6. Availability and Changes', 'QMenuFy may update, maintain, modify or temporarily restrict parts of the service when reasonably necessary for security, maintenance or operational reasons. Continuous uninterrupted availability is not guaranteed.'],
['7. Suspension and Termination', 'Restaurant access may be suspended or terminated where necessary to protect the platform, address misuse, respond to security concerns or comply with applicable legal requirements.'],
['8. Content and Responsibility', 'Restaurant account holders remain responsible for the content and information they submit. QMenuFy does not guarantee the accuracy of restaurant-provided prices, descriptions, availability or other menu information.'],
['9. Limitation', 'To the extent permitted by applicable law, QMenuFy is not responsible for losses arising from inaccurate restaurant content, unavailable third-party infrastructure or misuse of account credentials by the account holder. Nothing in these terms excludes rights or responsibilities that cannot legally be excluded.'],
['10. Changes to These Terms', 'These terms may be updated as the service changes. The latest version will be published on this page with an updated revision date.'],
],
],
'privacy' => [
'title' => 'Privacy Policy',
'intro' => 'This Privacy Policy explains how QMenuFy handles information when restaurant representatives use the platform and when visitors view public digital menus.',
'sections' => [
['1. Information We Handle', 'Depending on platform use, information may include account names, email addresses, password hashes, restaurant names, menu descriptions, contact details, addresses, product information and language preferences. Technical information necessary to operate and protect the platform may also be processed, such as session data, security-related events and server logs.'],
['2. How Information Is Used', 'Information is used to provide restaurant accounts and dashboard access, display restaurant menus and translations, maintain platform security and prevent unauthorized access, respond to support requests, and maintain and improve platform functionality.'],
['3. Passwords and Account Security', 'Account passwords are stored as password hashes rather than readable passwords. Users must keep their login credentials confidential and notify support if they suspect unauthorized account access.'],
['4. Public Restaurant Information', 'Restaurant names, descriptions, addresses, contact details, categories and products may be visible through public digital menus. Restaurant account holders are responsible for ensuring that submitted information is accurate and appropriate for public display.'],
['5. Sharing of Information', 'QMenuFy does not make restaurant account information publicly available through the menu interface unless it is intended for public display. Information may be handled by hosting or infrastructure providers where necessary to operate the service, or disclosed when required by applicable law.'],
['6. Data Retention', 'Information may be retained for as long as necessary to provide the service, maintain account records, protect platform security and meet applicable legal obligations. Retention periods may depend on the type of information and operational requirements.'],
['7. Your Requests', 'For questions or requests concerning account information, contact QMenuFy support. Requests may require verification before action is taken.'],
['8. Policy Changes', 'This policy may be updated when the platform or its data practices change. The latest version will be published on this page with an updated revision date.'],
],
],
],
'tr' => [
'terms' => [
'title' => 'Hizmet Koşulları',
'intro' => 'Bu Hizmet Koşulları, restoranlar için dijital menüler oluşturma ve görüntüleme platformu olan QMenuFy kullanımının temel şartlarını açıklar.',
'sections' => [
['1. Hizmet', 'QMenuFy; kategoriler, ürünler, çeviriler ve QR kod erişimi dahil olmak üzere restoran hesap yönetimi ve herkese açık dijital menü işlevleri sunar. QMenuFy bir dijital menü platformudur. Menü üzerinden yemek hazırlama, teslimat, masa rezervasyonu, ödeme işleme veya çevrimiçi sipariş hizmeti sunmaz.'],
['2. Hesaplar', 'Restoran hesapları QMenuFy platform yöneticisi tarafından oluşturulur. Herkese açık kendi kendine kayıt özelliği bulunmaz. Hesap sahipleri doğru bilgiler vermeli ve giriş bilgilerini güvenli tutmalıdır.'],
['3. Restoranın Sorumlulukları', 'Restoranlar doğru restoran ve menü bilgileri sağlamalı, yükledikleri metin ve görselleri kullanma haklarına sahip olmalı, hesap bilgilerini gizli tutmalı, herkese açık menü içeriklerinin yasal olmasını sağlamalı ve güncel olmayan fiyat, açıklama ve iletişim bilgilerini yenilemelidir.'],
['4. Herkese Açık Menüler ve QR Kodları', 'Herkese açık menülere restorana özel bağlantılar ve QR kodları üzerinden erişilir. Restoran kullanıcıları kendilerine atanmış QR kodunu indirebilir ancak restoran panelinden platform QR kodu oluşturamaz veya değiştiremez. Yayınlanan menü bilgilerinin doğruluğunu kontrol etmek restoranın sorumluluğundadır.'],
['5. Kabul Edilebilir Kullanım', 'Başka bir restoranın hesabına veya verilerine erişmeye çalışmak, platform güvenliğine müdahale etmek, yasa dışı içerik yüklemek veya hizmetin çalışmasını aksatacak şekilde kullanmak yasaktır.'],
['6. Kullanılabilirlik ve Değişiklikler', 'QMenuFy güvenlik, bakım veya operasyonel nedenlerle hizmetin bazı bölümlerini güncelleyebilir, bakım yapabilir, değiştirebilir veya geçici olarak kısıtlayabilir. Kesintisiz hizmet garantisi verilmez.'],
['7. Askıya Alma ve Sonlandırma', 'Platformu korumak, kötüye kullanımı ele almak, güvenlik sorunlarına yanıt vermek veya yürürlükteki yasal gerekliliklere uymak için restoran erişimi askıya alınabilir veya sonlandırılabilir.'],
['8. İçerik ve Sorumluluk', 'Restoran hesap sahipleri gönderdikleri içerik ve bilgilerden sorumludur. QMenuFy, restoran tarafından sağlanan fiyatların, açıklamaların, müsaitlik bilgilerinin veya diğer menü bilgilerinin doğruluğunu garanti etmez.'],
['9. Sorumluluğun Sınırlandırılması', 'Yürürlükteki hukukun izin verdiği ölçüde QMenuFy; hatalı restoran içeriğinden, üçüncü taraf altyapısının kullanılamamasından veya hesap bilgilerinin kötüye kullanılmasından kaynaklanan kayıplardan sorumlu değildir. Bu koşullar, kanunen hariç tutulamayacak hak veya sorumlulukları ortadan kaldırmaz.'],
['10. Koşullardaki Değişiklikler', 'Hizmet değiştikçe bu koşullar güncellenebilir. En güncel sürüm, güncelleme tarihiyle birlikte bu sayfada yayımlanır.'],
],
],
'privacy' => [
'title' => 'Gizlilik Politikası',
'intro' => 'Bu Gizlilik Politikası, restoran temsilcileri platformu kullandığında ve ziyaretçiler herkese açık dijital menüleri görüntülediğinde QMenuFy’nin bilgileri nasıl işlediğini açıklar.',
'sections' => [
['1. İşlediğimiz Bilgiler', 'Platformun kullanımına bağlı olarak hesap adları, e-posta adresleri, parola özetleri (hash), restoran adları, menü açıklamaları, iletişim bilgileri, adresler, ürün bilgileri ve dil tercihleri işlenebilir. Oturum verileri, güvenlikle ilgili olaylar ve sunucu kayıtları gibi platformun işletilmesi ve korunması için gerekli teknik bilgiler de işlenebilir.'],
['2. Bilgilerin Kullanımı', 'Bilgiler; restoran hesapları ve panel erişimi sağlamak, menüleri ve çevirileri görüntülemek, platform güvenliğini korumak ve yetkisiz erişimi önlemek, destek taleplerini yanıtlamak ve platform işlevlerini sürdürüp geliştirmek için kullanılır.'],
['3. Parolalar ve Hesap Güvenliği', 'Hesap parolaları okunabilir biçimde değil, parola özeti olarak saklanır. Kullanıcılar giriş bilgilerini gizli tutmalı ve yetkisiz erişim şüphesi durumunda desteğe haber vermelidir.'],
['4. Herkese Açık Restoran Bilgileri', 'Restoran adları, açıklamaları, adresleri, iletişim bilgileri, kategorileri ve ürünleri herkese açık dijital menülerde görüntülenebilir. Gönderilen bilgilerin doğruluğunu ve kamuya açık gösterime uygunluğunu sağlamak restoran hesabı sahibinin sorumluluğundadır.'],
['5. Bilgilerin Paylaşılması', 'QMenuFy, restoran hesabı bilgilerini menü arayüzünde yalnızca herkese açık olması amaçlanan bilgiler dışında yayımlamaz. Hizmetin işletilmesi için gerekli olduğunda bilgiler barındırma veya altyapı sağlayıcıları tarafından işlenebilir ya da yürürlükteki hukuk gerektiriyorsa açıklanabilir.'],
['6. Verilerin Saklanması', 'Bilgiler; hizmeti sunmak, hesap kayıtlarını tutmak, platform güvenliğini korumak ve yasal yükümlülükleri yerine getirmek için gerekli olduğu sürece saklanabilir. Saklama süresi bilgi türüne ve operasyonel gerekliliklere bağlıdır.'],
['7. Talepleriniz', 'Hesap bilgileriyle ilgili sorularınız veya talepleriniz için QMenuFy desteğiyle iletişime geçin. İşlem yapılmadan önce doğrulama istenebilir.'],
['8. Politika Değişiklikleri', 'Platform veya veri işleme uygulamaları değiştiğinde bu politika güncellenebilir. En güncel sürüm ilgili tarih ile bu sayfada yayımlanır.'],
],
],
],
'de' => [
'terms' => [
'title' => 'Nutzungsbedingungen',
'intro' => 'Diese Nutzungsbedingungen beschreiben die grundlegenden Regeln für die Nutzung von QMenuFy, einer Plattform zur Erstellung und Anzeige digitaler Restaurant-Speisekarten.',
'sections' => [
['1. Der Dienst', 'QMenuFy bietet die Verwaltung von Restaurantkonten und öffentliche digitale Speisekarten mit Kategorien, Produkten, Übersetzungen und QR-Code-Zugang. QMenuFy ist eine Plattform für digitale Speisekarten. Die Plattform bietet keine Speisenzubereitung, Lieferung, Tischreservierung, Zahlungsabwicklung oder Online-Bestellung über die Speisekarte an.'],
['2. Konten', 'Restaurantkonten werden von einem QMenuFy-Plattformadministrator erstellt. Eine öffentliche Selbstregistrierung ist nicht verfügbar. Kontoinhaber müssen korrekte Angaben machen und ihre Zugangsdaten sicher aufbewahren.'],
['3. Verantwortlichkeiten des Restaurants', 'Restaurants müssen korrekte Restaurant- und Speisekarteninformationen bereitstellen, die Nutzungsrechte für hochgeladene Texte und Bilder besitzen, Zugangsdaten vertraulich behandeln, rechtmäßige öffentliche Inhalte sicherstellen und veraltete Preise, Beschreibungen und Kontaktdaten aktualisieren.'],
['4. Öffentliche Speisekarten und QR-Codes', 'Öffentliche Speisekarten sind über restaurantspezifische Links und QR-Codes erreichbar. Restaurantkonten können den zugewiesenen QR-Code herunterladen, aber über das Restaurant-Dashboard keine Plattform-QR-Codes erstellen oder ersetzen. Das Restaurant ist für die Richtigkeit der veröffentlichten Informationen verantwortlich.'],
['5. Zulässige Nutzung', 'Es ist untersagt, auf Konten oder Daten anderer Restaurants zuzugreifen, die Plattformsicherheit zu beeinträchtigen, rechtswidrige Inhalte hochzuladen oder den Betrieb des Dienstes zu stören.'],
['6. Verfügbarkeit und Änderungen', 'QMenuFy kann Teile des Dienstes aus Sicherheits-, Wartungs- oder betrieblichen Gründen aktualisieren, warten, ändern oder vorübergehend einschränken. Eine ununterbrochene Verfügbarkeit wird nicht garantiert.'],
['7. Sperrung und Beendigung', 'Der Zugang eines Restaurants kann gesperrt oder beendet werden, wenn dies zum Schutz der Plattform, zur Behandlung von Missbrauch, bei Sicherheitsbedenken oder zur Einhaltung geltender gesetzlicher Anforderungen erforderlich ist.'],
['8. Inhalte und Verantwortung', 'Restaurantkontoinhaber bleiben für die von ihnen eingereichten Inhalte und Informationen verantwortlich. QMenuFy garantiert nicht die Richtigkeit von Preisen, Beschreibungen, Verfügbarkeiten oder anderen vom Restaurant bereitgestellten Menüinformationen.'],
['9. Haftungsbeschränkung', 'Soweit gesetzlich zulässig, haftet QMenuFy nicht für Verluste aufgrund unrichtiger Restaurantinhalte, nicht verfügbarer Drittanbieter-Infrastruktur oder des Missbrauchs von Zugangsdaten durch den Kontoinhaber. Gesetzlich nicht ausschließbare Rechte und Pflichten bleiben unberührt.'],
['10. Änderungen dieser Bedingungen', 'Diese Bedingungen können bei Änderungen des Dienstes aktualisiert werden. Die aktuelle Version wird mit dem jeweiligen Änderungsdatum auf dieser Seite veröffentlicht.'],
],
],
'privacy' => [
'title' => 'Datenschutzerklärung',
'intro' => 'Diese Datenschutzerklärung erläutert, wie QMenuFy Informationen verarbeitet, wenn Restaurantvertreter die Plattform nutzen und Besucher öffentliche digitale Speisekarten ansehen.',
'sections' => [
['1. Verarbeitete Informationen', 'Je nach Nutzung können Kontonamen, E-Mail-Adressen, Passwort-Hashes, Restaurantnamen, Menübeschreibungen, Kontaktdaten, Adressen, Produktinformationen und Spracheinstellungen verarbeitet werden. Auch technische Informationen, die für Betrieb und Schutz der Plattform erforderlich sind, wie Sitzungsdaten, sicherheitsbezogene Ereignisse und Serverprotokolle, können verarbeitet werden.'],
['2. Verwendung der Informationen', 'Informationen werden verwendet, um Restaurantkonten und Dashboard-Zugriff bereitzustellen, Speisekarten und Übersetzungen anzuzeigen, die Plattformsicherheit zu gewährleisten und unbefugten Zugriff zu verhindern, Supportanfragen zu beantworten sowie die Plattformfunktionen zu warten und zu verbessern.'],
['3. Passwörter und Kontosicherheit', 'Passwörter werden als Passwort-Hashes und nicht im lesbaren Klartext gespeichert. Nutzer müssen ihre Zugangsdaten vertraulich behandeln und den Support informieren, wenn sie einen unbefugten Zugriff vermuten.'],
['4. Öffentliche Restaurantinformationen', 'Restaurantnamen, Beschreibungen, Adressen, Kontaktdaten, Kategorien und Produkte können über öffentliche digitale Speisekarten sichtbar sein. Restaurantkontoinhaber sind dafür verantwortlich, dass die eingereichten Informationen korrekt und für die öffentliche Anzeige geeignet sind.'],
['5. Weitergabe von Informationen', 'QMenuFy veröffentlicht Kontoinformationen nicht über die Menüoberfläche, sofern diese nicht zur öffentlichen Anzeige bestimmt sind. Informationen können von Hosting- oder Infrastrukturanbietern verarbeitet werden, soweit dies für den Betrieb erforderlich ist, oder offengelegt werden, wenn geltendes Recht dies verlangt.'],
['6. Datenspeicherung', 'Informationen können so lange gespeichert werden, wie dies zur Bereitstellung des Dienstes, zur Führung von Kontounterlagen, zum Schutz der Plattformsicherheit und zur Erfüllung gesetzlicher Pflichten erforderlich ist. Die Aufbewahrungsdauer hängt von der Art der Informationen und betrieblichen Anforderungen ab.'],
['7. Ihre Anfragen', 'Bei Fragen oder Anfragen zu Kontoinformationen wenden Sie sich bitte an den QMenuFy-Support. Vor einer Bearbeitung kann eine Überprüfung erforderlich sein.'],
['8. Änderungen der Richtlinie', 'Diese Richtlinie kann aktualisiert werden, wenn sich die Plattform oder ihre Datenverarbeitung ändert. Die aktuelle Version wird mit dem jeweiligen Datum auf dieser Seite veröffentlicht.'],
],
],
],
];

$labels = [
'sq' => ['legal'=>'INFORMACION LIGJORE','updated'=>'Përditësuar më: 29 dhjetor 2026','home'=>'Ballina','terms'=>'Kushtet e Shërbimit','privacy'=>'Privatësia','contact'=>'Kontakt','support'=>'Mbështetje','rights'=>'Të gjitha të drejtat e rezervuara.','email'=>'Email','whatsapp'=>'WhatsApp'],
'en' => ['legal'=>'LEGAL INFORMATION','updated'=>'Last updated: December 29, 2026','home'=>'Home','terms'=>'Terms of Service','privacy'=>'Privacy Policy','contact'=>'Contact','support'=>'Support','rights'=>'All rights reserved.','email'=>'Email','whatsapp'=>'WhatsApp'],
'tr' => ['legal'=>'YASAL BİLGİLER','updated'=>'Son güncelleme: 29 Aralık 2026','home'=>'Ana sayfa','terms'=>'Hizmet Koşulları','privacy'=>'Gizlilik Politikası','contact'=>'İletişim','support'=>'Destek','rights'=>'Tüm hakları saklıdır.','email'=>'E-posta','whatsapp'=>'WhatsApp'],
'de' => ['legal'=>'RECHTLICHE INFORMATIONEN','updated'=>'Zuletzt aktualisiert: 29. Dezember 2026','home'=>'Startseite','terms'=>'Nutzungsbedingungen','privacy'=>'Datenschutz','contact'=>'Kontakt','support'=>'Support','rights'=>'Alle Rechte vorbehalten.','email'=>'E-Mail','whatsapp'=>'WhatsApp'],
];

$defaultLanguage = 'sq';
$language = $defaultLanguage;
$selected = $content[$language][$page];
$metaTitle = $selected['title'] . ' - QMenuFy';
$metaDescription = $selected['intro'];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= $escape($metaDescription) ?>">
    <meta name="robots" content="index,follow">
    <?php if ($canonicalUrl !== ''): ?>
    <link rel="canonical" href="<?= $escape($canonicalUrl) ?>">
    <?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="QMenuFy">
    <meta property="og:title" content="<?= $escape($metaTitle) ?>">
    <meta property="og:description" content="<?= $escape($metaDescription) ?>">
    <?php if ($canonicalUrl !== ''): ?>
    <meta property="og:url" content="<?= $escape($canonicalUrl) ?>">
    <meta property="og:image" content="<?= $escape($ogImageUrl) ?>">
    <?php endif; ?>
    <meta property="og:locale" content="sq_AL">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $escape($metaTitle) ?>">
    <meta name="twitter:description" content="<?= $escape($metaDescription) ?>">
    <?php if ($ogImageUrl !== ''): ?>
    <meta name="twitter:image" content="<?= $escape($ogImageUrl) ?>">
    <meta name="twitter:image:alt" content="QMenuFy digital QR menu platform">
    <?php endif; ?>
    <title><?= $escape($metaTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/legal.css">
    <script defer src="/assets/js/legal.js"></script>
</head>
<body>
<div class="legal-shell">
    <header class="legal-header">
        <a class="legal-brand" href="/" aria-label="QMenuFy home">QMenuFy</a>
        <div class="legal-header-actions">
            <div class="legal-language" id="legal-language">
                <button class="legal-language-trigger" type="button" aria-expanded="false" aria-label="Choose language">
                    <span class="legal-current-flag">🇦🇱</span>
                    <span class="legal-chevron">⌄</span>
                </button>
                <div class="legal-language-menu">
                    <button type="button" data-language="sq">🇦🇱 <span>Shqip</span></button>
                    <button type="button" data-language="en">🇬🇧 <span>English</span></button>
                    <button type="button" data-language="tr">🇹🇷 <span>Türkçe</span></button>
                    <button type="button" data-language="de">🇩🇪 <span>Deutsch</span></button>
                </div>
            </div>
        </div>
    </header>

    <main class="legal-main">
        <div class="legal-heading">
            <span class="legal-eyebrow" data-legal-label="legal"><?= $escape($labels[$language]['legal']) ?></span>
            <h1 data-legal-title><?= $escape($selected['title']) ?></h1>
            <p class="legal-updated" data-legal-label="updated"><?= $escape($labels[$language]['updated']) ?></p>
        </div>

        <article class="legal-card">
            <p class="legal-intro" data-legal-intro><?= $escape($selected['intro']) ?></p>
            <div class="legal-sections" data-legal-sections>
                <?php foreach ($selected['sections'] as $section): ?>
                    <section>
                        <h2><?= $escape($section[0]) ?></h2>
                        <p><?= $escape($section[1]) ?></p>
                    </section>
                <?php endforeach; ?>
                <section>
                    <h2>11. <?= $escape($labels[$language]['contact']) ?></h2>
                    <p><?= $escape($labels[$language]['email']) ?>: <a href="mailto:info@qmenufy.com">info@qmenufy.com</a></p>
                    <p><?= $escape($labels[$language]['whatsapp']) ?>: <a href="https://wa.me/38349317381" target="_blank" rel="noopener noreferrer">+383 49 317 381</a></p>
                </section>
            </div>
        </article>
    </main>

    <footer class="legal-footer">
        <div class="legal-footer-main">
            <div class="legal-footer-brand">
                <a href="/">QMenuFy</a>
                <p data-legal-tagline>Digital menus, made simple.</p>
            </div>
            <div class="legal-footer-column">
                <span data-legal-label="contact"><?= $escape($labels[$language]['contact']) ?></span>
                <a href="mailto:info@qmenufy.com">info@qmenufy.com</a>
                <a href="https://wa.me/38349317381" target="_blank" rel="noopener noreferrer">+383 49 317 381</a>
            </div>
            <div class="legal-footer-column">
                <span data-legal-label="home"><?= $escape($labels[$language]['home']) ?></span>
                <a href="/" data-legal-link="home"><?= $escape($labels[$language]['home']) ?></a>
                <a href="/terms.php" data-legal-link="terms"><?= $escape($labels[$language]['terms']) ?></a>
                <a href="/privacy.php" data-legal-link="privacy"><?= $escape($labels[$language]['privacy']) ?></a>
            </div>
        </div>
        <div class="legal-footer-bottom">
            <span>© <?= date('Y') ?> QMenuFy. <span data-legal-label="rights"><?= $escape($labels[$language]['rights']) ?></span></span>
            <a href="https://qmenufy.com" data-legal-label="home"><?= $escape($labels[$language]['home']) ?></a>
        </div>
    </footer>
</div>

<script type="application/json" id="legal-translations"><?= json_encode([
    'page' => $page,
    'content' => $content,
    'labels' => $labels,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</body>
</html>
