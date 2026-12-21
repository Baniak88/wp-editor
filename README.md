# WWM Content Editor 0.1.0

Wersja testowa dla WordPressa 6.5+ z edytorem blokowym i PHP 7.4+. Przetestuj na kopii witryny. Wgraj ZIP w menu Wtyczki → Dodaj wtyczkę i aktywuj.

## Kopia strony z Elementora

W menu Strony wybierz **WWM · Edytuj kopię w blokach** przy stronie zawierającej dane Elementora. Przejrzyj listę pominiętych elementów, kliknij **Wstaw bloki**, sprawdź wynik i zapisz szkic. Import odczytuje lokalne dane _elementor_data. Elementor może być nieaktywny. Nie usuwaj go z witryny, dopóki inne strony lub szablony go potrzebują.

Obsługiwane są podstawowe nagłówki, akapity, listy, obrazy, przyciski, odstępy i separatory. Układ kolumn jest przybliżony. Motyw określa wygląd. Brak migracji CSS, szablonów, formularzy, dynamicznych pól, SEO i ustawień strony. Sprawdź także linki, widoczność na urządzeniach i teksty alternatywne.

## HTML

W menu Strony → WWM HTML wklej fragment albo otwórz plik HTML UTF-8 do 1 MB. Dla pełnego dokumentu pobierana jest zawartość body. Używaj stylów inline. Przycisk Utwórz szkic dodaje nową stronę z jednym blokiem Własny HTML. Komentarze, skrypty, iframe i bloki style nie są obsługiwane. WordPress filtruje HTML przy zapisie. Sprawdź wygląd w motywie przed publikacją. Podgląd blokuje zewnętrzne zasoby i nie pobiera plików powiązanych z HTML.

Otwórz studio.html lokalnie, aby wypróbować podgląd i pobieranie kodu bez WordPressa. Używaj zaufanych plików. Pobieranie zachowuje surowy kod.
