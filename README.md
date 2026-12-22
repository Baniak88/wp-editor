# WWM Content Editor 0.2.0

Wersja testowa dla WordPressa 6.5+ z edytorem blokowym i PHP 7.4+. Przetestuj na kopii witryny. Wgraj ZIP w menu Wtyczki → Dodaj wtyczkę i aktywuj.

## Edytuj tekst ze stylami

Wymaga WordPressa 6.7 lub nowszego, aktywnego Elementora i uprawnień do edycji oraz publikacji stron. Darmowy Elementor wystarcza dla obsługiwanych widżetów. Nie wyłączaj dodatków potrzebnych do działania innych elementów strony.

1. W menu Strony wybierz WWM · Edytuj tekst ze stylami.
2. Zmień jeden nagłówek, etykietę przycisku lub tekst statyczny. Fragmenty rozdzielone znacznikami mają osobne pola.
3. Kliknij Przygotuj podgląd, następnie Otwórz podgląd strony. Sprawdź tekst na telefonie i komputerze. Nowa próba zastępuje poprzednią nieopublikowaną zmianę.
4. Kliknij Opublikuj podmianę. W razie potrzeby wyczyść pamięć podręczną strony. Przycisk przywracania usuwa wszystkie podmiany WWM na stronie.

WWM zapisuje podmiany osobno i stosuje je podczas wyświetlania pojedynczej strony. Nie aktualizuje danych Elementora, treści wyszukiwarki WordPressa ani metadanych SEO. Po wyłączeniu WWM widać oryginalny tekst. Zmiana danych źródłowych Elementora zawiesza podmiany na danej stronie. Jeśli wygenerowany tekst nie zgadza się ze źródłem, WWM pozostawia oryginalny HTML. Nie obsługuje dynamicznych treści, shortcode ani widżetów Pro. Dłuższy tekst może inaczej się zawijać.

Testy lokalne PHP 8.3, WordPress 6.9 i Elementor Free 3.34.0 objęły porównanie HTML i przywrócenie oryginału w sekcjach oraz kontenerach. Nie obejmowały wszystkich motywów, dodatków ani pełnego przepływu w panelu.

## Kopia strony z Elementora

W menu Strony wybierz **WWM · Edytuj kopię w blokach** przy stronie zawierającej dane Elementora. Przejrzyj listę pominiętych elementów, kliknij **Wstaw bloki**, sprawdź wynik i zapisz szkic. Import odczytuje lokalne dane _elementor_data. Elementor może być nieaktywny. Nie usuwaj go z witryny, dopóki inne strony lub szablony go potrzebują.

Obsługiwane są podstawowe nagłówki, akapity, listy, obrazy, przyciski, odstępy i separatory. Układ kolumn jest przybliżony. Motyw określa wygląd. Brak migracji CSS, szablonów, formularzy, dynamicznych pól, SEO i ustawień strony. Sprawdź także linki, widoczność na urządzeniach i teksty alternatywne.

## HTML

W menu Strony → WWM HTML wklej fragment albo otwórz plik HTML UTF-8 do 1 MB. Dla pełnego dokumentu pobierana jest zawartość body. Używaj stylów inline. Przycisk Utwórz szkic dodaje nową stronę z jednym blokiem Własny HTML. Komentarze, skrypty, iframe i bloki style nie są obsługiwane. WordPress filtruje HTML przy zapisie. Sprawdź wygląd w motywie przed publikacją. Podgląd blokuje zewnętrzne zasoby i nie pobiera plików powiązanych z HTML.

Otwórz studio.html lokalnie, aby wypróbować podgląd i pobieranie kodu bez WordPressa. Używaj zaufanych plików. Pobieranie zachowuje surowy kod.
