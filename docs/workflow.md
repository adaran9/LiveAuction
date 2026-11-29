# Fluxul de lucru LiveAuction

Planul aprobat: `docs/plan-liveauction.md` (v3). Orice lucru în proiect urmează acest document.

## Reguli generale

- Nu se instalează pachete fără acordul utilizatorului.
- Nu se sare peste niciun pas. Dacă un pas nu se aplică, se spune de ce.
- Dacă planul are o problemă: stop și întrebare. Planul nu se modifică fără acord.
- La orice nesiguranță: se întreabă, nu se presupune.

## Pentru fiecare funcționalitate

### 1. Felie mică

- Felii verticale, câte una: migrare → model → interfață → serviciu → FormRequest → controller → pagină Vue → teste.
- Ordinea feliilor (din plan):
    1. `auctions` + `auction_images` (migrări, modele, enum-uri, factory-uri)
    2. Creare licitație cu poze
    3. Listare / căutare / recomandate
    4. Pagina licitației
    5. Plasare ofertă + live cu Reverb
    6. Închiderea licitațiilor expirate
    7. Ofertele mele / anunțurile mele
- Înainte de fiecare felie: 3–5 rânduri cu ce se face și ce fișiere se ating. Se așteaptă „ok”.

### 2. Arhitectură

Doar pentru feliile cu decizii noi (oferte live, concurență, închidere automată): opinia lui `senior-laravel-architect`, validată de utilizator înainte de cod.

### 3. Test întâi

- Întâi testele Pest care descriu comportamentul. Se rulează și se arată că pică din motivul corect.
- Obligatoriu: Feature tests pentru fiecare endpoint, Unit tests pentru fiecare serviciu (prin interfață, cu dependențele mock-uite).

### 4. Implementare

- Logica doar în `app/Services` (`<CeFace>Service`), interfețele în `app/Interfaces`, binding-urile doar în `ServicesServiceProvider`, controllere subțiri.
- Banii: serviciile lucrează doar în cenți (int). Conversia dolari ↔ cenți se face DOAR în FormRequest (intrare) și în Vue (afișare).

### 5. Verificări automate (toate trebuie să treacă, altfel se repară și se reia)

- `php artisan test` (toate testele)
- Teste de arhitectură Pest arch (lista de mai jos)
- Larastan / PHPStan, la nivelul stabilit
- Pint (PHP) și Prettier (JS/Vue)

### 6. Verificare în browser cu Playwright

- Se pornește aplicația: `php artisan serve`, `npm run dev`; pentru live și `reverb:start`, `queue:work`.
- Se parcurge fluxul feliei ca un utilizator real; screenshot-uri în `docs/screenshots/<felie>/`.
- Oferte live: DOUĂ contexte cu utilizatori diferiți; o ofertă dată într-unul apare în celălalt FĂRĂ refresh.
- Consola browserului: zero erori.

### 7. Design (doar pentru feliile cu pagini)

`unslop-design`: tokens deja stabilite, o singură culoare de accent (butonul de licitat), un singur element principal pe pagină (prețul curent). Se rulează `score` după fiecare pagină și se raportează scorul.

### 8. Raport de dovezi (obligatoriu, la finalul fiecărei felii)

| Verificare                  | Comandă rulată | Rezultat real (copiat din output) |
| --------------------------- | -------------- | --------------------------------- |
| Teste                       |                | trecute / picate                  |
| Arch tests                  |                |                                   |
| Larastan                    |                |                                   |
| Pint / Prettier             |                |                                   |
| Playwright                  |                | pași + căile screenshot-urilor    |
| unslop score                |                | (dacă e cazul)                    |
| Fișiere create / modificate |                |                                   |

Doar ce s-a rulat efectiv, niciodată „ar trebui să meargă”. Ce n-a putut fi verificat: „NEVERIFICAT” + motivul.

### 9. Commit

Un commit per felie, după aprobarea raportului, cu mesaj clar (`feat: ...`). Dacă proiectul nu are git, se întreabă utilizatorul și se inițializează.

## Teste de arhitectură (Pest arch) obligatorii

- Controllerele nu folosesc direct modelele Eloquent, doar interfețe de servicii.
- Fiecare clasă din `app/Services` se termină în „Service” și implementează o interfață din `app/Interfaces`.
- Nicio logică de business în modele (doar relații, casts, scopes).
- Fără `dd()`, `dump()`, `var_dump()`; fără `env()` în afara `config/`.

## Teste obligatorii specifice proiectului

- **Bani:** FormRequest transformă $12,500 în 1250000 cenți; serviciile nu primesc niciodată float; afișarea în Vue e $12,500.
- **Poze:** minim 1, maxim 12 pe licitație; fișiere pe disk-ul `public`; validare de tip și mărime.
- **Oferte:** o ofertă mai mică sau egală cu prețul curent e respinsă; proprietarul nu își poate licita mașina; nu se poate licita pe o licitație închisă.
- **Concurență:** două oferte simultane nu pot câștiga amândouă. Test explicit.
- **Închidere:** comanda programată închide doar licitațiile expirate și setează câștigătorul corect.
- **Live:** evenimentul de broadcast se trimite pe canalul corect, cu datele corecte.
