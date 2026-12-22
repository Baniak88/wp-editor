# WWM Content Editor 1.0.0-beta.8

**[Pobierz wp-editor-1.0.0-beta.8.zip](https://github.com/Baniak88/wp-editor/raw/refs/heads/main/downloads/wp-editor-1.0.0-beta.8.zip)**

W WordPressie wybierz **Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer**. Wskaż pobrany ZIP bez rozpakowywania. Do instalacji użyj paczki z folderu `downloads`. Opcja GitHub „Code → Download ZIP” pobiera całe repozytorium.

Suma SHA-256 paczki instalacyjnej

`69084d9edfbdad193e4be351e19bb10b80e64e598d48b592271a05ca905a3d96`

Wersja testowa dla WordPressa 6.5+ z edytorem blokowym i PHP 7.4+. Przetestuj na kopii witryny. Wgraj ZIP w menu Wtyczki → Dodaj wtyczkę i aktywuj.

## Beta 8 · język i powiadomienia

- Przełącznik **Polski / English** jest u góry pulpitu WWM Studio. Każda osoba wybiera język dla siebie. Bez wyboru obowiązuje język domyślny z ustawień, a gdy go nie ma, język WordPressa.
- Komunikaty zapisu i błędów są dostępne w obu językach.
- Powiadomienia WordPressa i innych wtyczek pojawiają się nad panelem, a nie w środku.

## Beta 7 · poprawka zapisu

Naprawiono komunikat „Nie zapisano. Unexpected token '<'” na stronach, na których Elementor lub dodatek dopisuje style do odpowiedzi serwera. Zapis się wtedy udawał, ale edytor tego nie rozpoznawał, a kolejna próba kończyła się informacją o zmienionej stronie.

## Beta 6 · efekty w szablonach

- Szablony i efekty są częścią paczki wtyczki. Instalujesz jeden ZIP.
- Ilustracja na początku strony ma osobny efekt w każdym szablonie: obrót talerza, malowanie ściany, wysuwany łuk, otwierany kadr albo pochylenie za kursorem.
- Dalsze sekcje, karty, pozycje cennika i pytania pojawiają się kolejno podczas przewijania. Karty i przyciski reagują na kursor.
- Efekty widać na stronie i w jej podglądzie, nie w edytorze. Pliki ładują się tylko na stronach z sekcjami szablonów.
- Osoby z włączonym ograniczeniem ruchu w systemie widzą stronę bez animacji. Po wyłączeniu wtyczki lub skryptów cała treść pozostaje widoczna.
- Aby wyłączyć efekt w sekcji, usuń klasę `wwm-fx` w ustawieniach bloku: Zaawansowane → Dodatkowe klasy CSS.
- Strony utworzone w wersji beta 5 nie mają tych klas. Utwórz stronę ponownie lub dodaj klasę `wwm-fx` do głównych grup.

## Beta 5 · szablony stron

W **Strony → WWM Studio** wybierz szablon w części **Nowa strona z szablonu**. Do wyboru: restauracja, remonty, salon urody, fizjoterapia i biuro rachunkowe. Powstaje szkic, który edytujesz w edytorze blokowym WordPressa.

- Szablony składają się wyłącznie ze standardowych bloków, więc strona działa także po wyłączeniu WWM. Nie edytujesz ich w edytorze wizualnym WWM, który obsługuje dokumenty Elementora.
- Teksty, ceny, godziny i dane kontaktowe są przykładowe. Zmień je przed publikacją. Odpowiedzi w częstych pytaniach częściowo zawierają wskazówki, co wpisać.
- Projekty i ilustracje są oryginalne. Ilustracja trafia do biblioteki mediów, a kolejne użycie szablonu korzysta z tej samej kopii. Możesz ją zastąpić własnym zdjęciem.
- Treść powstaje w języku ustawionym dla panelu WWM. Czcionki tekstu i szerokość zależą od motywu.
- Szablony tworzy osoba z uprawnieniem do edycji stron. W trybie klienta widzi je tylko administrator.

Szablony sprawdzono na WordPressie 6.9.4 z motywem Twenty Twenty-Five, po polsku i po angielsku, przy szerokości 1360 i 390 px.

## Beta 4 · wygodniejsza obsługa

- **WWM Studio** otwiera się listą stron z Elementora z wyszukiwarką i przyciskiem Edytuj. Diagnostyka rozwija się sama, gdy coś wymaga sprawdzenia.
- **Zapis** pokazuje listę zmienianych elementów w oknie edytora. Po zapisie wracasz do tego samego elementu, szerokości i miejsca na stronie.
- **Błędy** treści, linku, rozmiaru i CSS widać przy polu podczas pisania. Próba zapisu prowadzi do pola, które trzeba poprawić.
- **Niezapisane zmiany** wracają same po odświeżeniu. Możesz je odrzucić jednym przyciskiem i cofnąć tę decyzję.
- **Kolory** bez ustawionej wartości są oznaczone jako puste. Każdy kolor można usunąć osobno.
- **Struktura** pomija kontenery z jednym elementem, a pozostałe podpisuje ich pierwszym tekstem.
- **Telefon** ma większe przyciski. SEO, historia i pozostałe narzędzia są w wyszukiwarce poleceń (ikona lupy).
- **HTML Studio** przyjmuje plik upuszczony na pole kodu, cofa wyczyszczenie lub zamianę kodu i ostrzega przed wyjściem bez zapisania.

Wersję beta 4 sprawdzono w przeglądarce na WordPressie 6.9.4 z atrapą Elementora, która odtwarza układ jego HTML. Nie sprawdzono jej z prawdziwym Elementorem. Wyniki testów poniżej dotyczą wcześniejszych wersji.

## Beta 3 · kontrola SEO i integracje

W edytorze wizualnym kliknij **SEO**. Panel ma dwie osobne części.

1. **Treść w podglądzie** analizuje aktualny DOM, w tym niezapisane zmiany, H1, pominięte poziomy nagłówków, brakujące i puste atrybuty alt oraz etykiety linków. Wynik obejmuje także elementy motywu. Pusty alt jest właściwy dla obrazu dekoracyjnego. Przy rozpoznanych widżetach można przejść do edycji z raportu.
2. **Sprawdź opublikowaną wersję** pobiera HTML z adresu publicznego bez logowania, z tej samej domeny i bez wysyłania treści do zewnętrznej usługi SEO. Sprawdza liczbę i zawartość tytułów, opisów, linków kanonicznych, dyrektywy robots i Googlebot, nagłówek X-Robots-Tag, og:image, składnię JSON-LD oraz H1. Nie uruchamia skryptów pobranej strony. Raport nie potwierdza indeksacji w Google ani jakości schematu. Strona po przekierowaniu, pamięć CDN, zgody i różne wersje językowe mogą wpływać na wynik.

WWM nie dopisuje publicznych metatagów, map witryny ani danych strukturalnych. Zmiany SEO wprowadzaj w dedykowanej wtyczce. WWM odczytuje zapisane pola Yoast SEO i Rank Math oraz wykrywa również AIOSEO, SEOPress i The SEO Framework. Wykrycie nie oznacza testu integracji. Nagłówek X-Robots-Tag: noindex, nofollow dotyczy autoryzowanego podglądu WWM. Wyklucz parametr wwm_canvas z cache po stronie serwera i CDN.

### Zachowanie zapisu

- Zapis WWM działa na HTML strony. Nie zmienia post_content, danych SEO ani indeksów wyszukiwania.
- Trwały zapis w Elementorze dla prostych statycznych stron i wpisów może odtworzyć post_content metodą Elementora, jeśli pole było puste lub dokładnie odpowiadało poprzedniemu wynikowi Elementora. Zapis przechodzi przez wp_update_post. WWM zachowuje kopię na potrzeby cofania. Odrębna treść, bloki Gutenberga, produkty, nieobsługiwane widżety i treści dynamiczne są pomijane przy synchronizacji. Filtr wwm_sync_post_content przyjmuje wartość logiczną i ID dokumentu, pozwala wyłączyć synchronizację.
- Integracje odświeżania pamięci uruchamiają litespeed_purge_post i rocket_clean_post, gdy są dostępne. Własne dodatki mogą użyć akcji wwm_document_saved z ID i trybem wwm, elementor lub restore. WWM nie czyści całego cache serwisu.

Lokalny test na WordPressie 6.9 z Elementor Free 3.34.0 i motywem Twenty Twenty-Five sprawdził oddzielnie Yoast SEO 26.6 i Rank Math 1.0.285. Testowano pojedynczy tytuł, opis i canonical przed trwałym zapisem, po nim i po cofnięciu. Test WooCommerce 10.4.3 dotyczył panelu danych produktu. Wywołania czyszczenia cache były symulowane. Brak gwarancji zgodności z innymi wersjami i kombinacjami rozszerzeń.

## Edytor wizualny w wersji beta 2

Kliknij widżet na podglądzie lub wybierz go w drzewie po prawej. Po lewej przełączaj zakładki Treść i Styl. Podwójne kliknięcie tekstu na stronie zaznacza zawartość pola w panelu. Drzewo pokazuje elementy rozpoznane przez WWM oraz ich sekcje, kolumny i kontenery. Służy do nawigacji. Przenoszenie i duplikowanie bloków jest dostępne w Gutenbergu.

- Wybierz urządzenie lub podaj szerokość od 320 do 2560 px. Szerszy podgląd jest skalowany do dostępnego miejsca. Na telefonie otwórz strukturę ikoną warstw.
- Przeciągnij wewnętrzną krawędź panelu na dużym ekranie. Dwuklik przywróci domyślną szerokość. Szerokość zapamiętuje przeglądarka.
- Ctrl+K otwiera wyszukiwarkę poleceń i elementów, Ctrl+F wyszukuje w strukturze, P włącza podgląd bez paneli. Escape zamyka widok. Na Macu użyj Cmd.
- Ctrl+Z cofa, Ctrl+Shift+Z ponawia, Ctrl+S otwiera potwierdzenie zapisu w WWM. Podczas pisania w polu tekstowym cofanie działa na jego zawartości.
- Ikona W lub własne logo prowadzi do listy dokumentów. Zachowano osobne tryby zapisu z wersji beta 1.

## Nowe funkcje w wersji 1.0 beta

Najpierw wykonaj pełną kopię zapasową. Na witrynie testowej wybierz Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer i wskaż ZIP. Przy aktualizacji z 0.4.0 wybierz zastąpienie bieżącej wersji. Zachowaj tę samą nazwę folderu wp-editor.

- **Strony → WWM Studio**. Administrator ma diagnostykę wersji, domen, pamięci podręcznej i obecności wybranych dodatków. Panel zawiera skróty do natywnych narzędzi menu, nagłówka i stopki. Dostępność zależy od motywu. Ustaw nazwę, adres HTTPS logo oraz domyślny język.
- **Tryb klienta**. Dla osób bez uprawnienia manage_options ogranicza WWM do tekstu i zdjęć. Nie dodaje uprawnień do witryny. Nie zmienia dostępu do innych edytorów ani biblioteki plików. Przydziel odpowiednią rolę WordPressa.
- **Gutenberg**. Wybierz panel WWM Studio z menu edytora. Dodaj baner, usługi, kontakt lub FAQ. Przeciągaj, duplikuj lub przesuwaj główne bloki strzałkami. Sprawdź kotwice po powieleniu. Użyj standardowego zapisu WordPressa. Nowe sekcje są blokami WordPressa. Nie zmieniają danych Elementora.
- **Elementor**. Działa na stronach, wpisach oraz pojedynczych produktach WooCommerce z własnym dokumentem Elementora. Widżety dynamiczne i globalne szablony produktów pozostają poza zakresem. W panelu Odstępy, tło i CSS użyj żółtego przycisku Zapisz w WWM. Opcje układu nie są przenoszone do źródła Elementora. Pole CSS obsługuje pojedyncze deklaracje dla wybranego widżetu bez selektorów, funkcji, importów i adresów URL. Przykład `border: 1px solid #ccc; text-align: center;`.
- **Szkic**. Po krótkiej przerwie w pisaniu WWM zapisuje szkic edycji wizualnej w bieżącej karcie i tymczasowo na serwerze dla bieżącego użytkownika. Szkic serwerowy wygasa po maksymalnie 24 godzinach, może zniknąć wcześniej po opróżnieniu pamięci podręcznej. Nie publikuje zmian. Nie zastępuje kopii zapasowej.
- **WooCommerce**. W klasycznym panelu produktu karta WWM pokazuje SKU, status zapasów i brak zdjęcia. Zarządzanie cenami, zamówieniami i wariantami pozostaje w WooCommerce.
- **SEO**. Podgląd ostatniego zapisanego tytułu i opisu Yoast SEO lub Rank Math. Pola mogą zawierać zmienne. Ich edycja pozostaje w danej wtyczce.
- **Aktualizacje**. Administrator może włączyć odpytywanie GitHub Releases w repozytorium Baniak88/wp-editor. Wymagane stabilne wydanie z tagiem vX.Y.Z oraz załącznikiem wp-editor-X.Y.Z.zip. GitHub Source code.zip i same commity nie są wydaniami. O instalacji decydują ustawienia WordPressa. Test sprawdzania aktualizacji używał danych symulowanych.

## Edycja wizualna

Do tego trybu potrzebujesz WordPressa 6.7+, aktywnego Elementora oraz uprawnień do edycji i publikacji danego typu treści. Obsługiwane podstawowe widżety działają z darmowym Elementorem. Zachowaj dodatki potrzebne do wyświetlenia strony.

1. Na kopii witryny wybierz Strony → Wszystkie strony → WWM · Edytuj wizualnie. Możesz również użyć paska administracyjnego na stronie.
2. Kliknij widżet w podglądzie lub wyszukaj tekst na liście. Zmieniaj treść w panelu. Fragmenty rozdzielone znacznikami mają osobne pola.
3. W widżecie zdjęcia wybierz obraz z biblioteki WordPressa i sprawdź jego opis. Wybierz podobne proporcje. Po zmianie zdjęcia sprawdź również link do oryginału. Podgląd nie obsługuje galerii i elementów picture.
4. Sprawdź widok komputera, tabletu i telefonu. Opcjonalny kolor i rozmiar czcionki dostępne są dla zwykłego tekstu, nagłówka i przycisku. Rozmiar na telefon działa do 767 px. Dłuższy tekst może zmienić układ.
5. Wybierz tryb zapisu i potwierdź. Zapis na opublikowanej stronie działa od razu. Nie zmienia statusu strony. Wyczyść zewnętrzną pamięć podręczną i sprawdź wynik po wylogowaniu.

### Dwa sposoby zapisu

- **Zapisz w WWM** (żółty, Ctrl+S) zachowuje osobne podmiany. Wyłączenie WWM usuwa ich efekt na stronie.
- **Zapisz w Elementorze** (zielony) przenosi wszystkie podmiany z podglądu do dokumentu Elementora, również zmiany wcześniej zapisane w WWM. Wymaga uprawnień do edycji dokumentu. Przed zapisem zamknij inne karty edytora. Po zapisie otwórz Elementor ponownie. Zmiany zostają po wyłączeniu WWM. Podmiany WWM dla poprzedniej wersji źródła stają się nieaktywne.

Trwały zapis aktualizuje _elementor_data i unieważnia pamięć podręczną dokumentu oraz jego CSS. Nie uruchamia pełnego cyklu zapisu Elementora. Synchronizacja post_content zależy od rodzaju dokumentu i jego treści. WWM nie przebudowuje samodzielnie indeksów wyszukiwania ani metadanych SEO. Rozmiar mobilny w Elementorze zależy od konfiguracji punktów przerwania. Przy powiązaniach ze stylami globalnymi, lokalnej zmianie ALT różnej od wartości w bibliotece lub niejednoznacznej strukturze zapis może być zablokowany. Użyj wtedy zapisu w WWM. Zapis bezpośredni wymaga aktywnego Elementora.

### Kopia dokumentu Elementora

Przed trwałym zapisem WWM weryfikuje kopię danych dokumentu. W sekcji **Historia i przywracanie** wybierz **Cofnij zapis w Elementorze**. Dostępny jest jeden krok, a po cofnięciu można ponowić zapis. Cofnięcie może ponownie uaktywnić wcześniejsze podmiany WWM. Późniejsza zmiana dokumentu lub zapis w WWM mogą zablokować cofnięcie. Kopia nie obejmuje załączników, ustawień motywu ani globalnych stylów. Przed użyciem na produkcji wykonaj pełną kopię witryny.

### Historia WWM

Przed zapisem użyj strzałek cofania i ponawiania. Po odświeżeniu tej samej karty edytor może odzyskać zmiany z pamięci sesji. Historia przechowuje do 10 poprzednich stanów podmian, przy dużych danych tylko ostatni. Wczytaj wybrany stan albo przywróć oryginał i potwierdź zapis. Historia nie zastępuje kopii zapasowej witryny.

### Zgodność

Po użyciu żółtego przycisku WWM zapisuje zmiany oddzielnie od danych Elementora. Po wyłączeniu WWM widać oryginał. Edycja w Elementorze może zawiesić wszystkie podmiany na stronie. Ponowny zapis w WWM po zmianie źródła rozpoczyna nową historię. Edytor sprawdza wersję źródła i podmian, ale nie śledzi zmian motywu, globalnego CSS ani innych wtyczek. Starsze opublikowane podmiany 0.2 są odczytywane. Prywatne podglądy 0.2 nie są importowane.

Podmiany dotyczą pojedynczych dokumentów na froncie. Nie zmieniają indeksu wyszukiwarki WordPressa, eksportu Elementora, SEO ani kanałów RSS. Obsługiwane są statyczne nagłówki, teksty, etykiety przycisków, pojedyncze zdjęcia i pojedyncze istniejące linki. Rozpoznawanie tekstów w blokach z ikoną, blokach ze zdjęciem i opiniach jest eksperymentalne. WWM pomija treści dynamiczne, shortcode i nierozpoznane struktury. Jeśli podmieniane elementy przestaną pasować do HTML, strona pokaże oryginał.

Panel i podgląd wymagają tej samej domeny, protokołu i portu oraz możliwości osadzania strony. Podgląd blokuje skrypty, więc animacje i interaktywne elementy mogą wyglądać inaczej. Ustawienia pamięci podręcznej serwera powinny pomijać zalogowanych użytkowników i parametr wwm_canvas.

### Testy

Lokalnie sprawdzono PHP 8.3, WordPress 6.9 i Elementor Free 3.34.0. Po trwałym zapisie sprawdzono odczyt dokumentu i wyświetlanie strony z wyłączonym WWM oraz dokładne przywrócenie danych. Testy obejmowały sekcje i kontenery, zapis AJAX, zdjęcie, link, przywracanie, historię i odrzucenie starej wersji. Interakcje przeglądarki sprawdzono na przykładzie z HTML Elementora i przykładowym CSS. Przed użyciem na stronie produkcyjnej przetestuj panel z własnym motywem i dodatkami.

## Kopia strony z Elementora

W menu Strony wybierz **WWM · Edytuj kopię w blokach** przy stronie zawierającej dane Elementora. Przejrzyj listę pominiętych elementów, kliknij **Wstaw bloki**, sprawdź wynik i zapisz szkic. Import odczytuje lokalne dane _elementor_data. Elementor może być nieaktywny. Nie usuwaj go z witryny, dopóki inne strony lub szablony go potrzebują.

Obsługiwane są podstawowe nagłówki, akapity, listy, obrazy, przyciski, odstępy i separatory. Układ kolumn jest przybliżony. Motyw określa wygląd. Brak migracji CSS, szablonów, formularzy, dynamicznych pól, SEO i ustawień strony. Sprawdź także linki, widoczność na urządzeniach i teksty alternatywne.

## HTML

W menu Strony → WWM HTML wklej fragment albo otwórz plik HTML UTF-8 do 1 MB. Dla pełnego dokumentu pobierana jest zawartość body. Używaj stylów inline. Przycisk Utwórz szkic dodaje nową stronę z jednym blokiem Własny HTML. Komentarze, skrypty, iframe i bloki style nie są obsługiwane. WordPress filtruje HTML przy zapisie. Sprawdź wygląd w motywie przed publikacją. Podgląd blokuje zewnętrzne zasoby i nie pobiera plików powiązanych z HTML.

Otwórz studio.html lokalnie, aby wypróbować podgląd i pobieranie kodu bez WordPressa. Używaj zaufanych plików. Pobieranie zachowuje surowy kod.
