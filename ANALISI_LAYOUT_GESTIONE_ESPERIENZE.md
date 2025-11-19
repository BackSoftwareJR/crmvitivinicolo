# Analisi Layout Gestione Esperienze - Lato Cantina

## Panoramica Generale

Il sistema di gestione esperienze lato cantina utilizza un design **Apple-style** pulito ed elegante, caratterizzato da:
- **Minimalismo**: Spazi bianchi generosi, elementi essenziali
- **Tipografia raffinata**: Font Inter per testi, Playfair Display per titoli
- **Colori sobri**: Palette neutra con accenti dorati (#C9A961) usati con parsimonia
- **Micro-interazioni**: Transizioni fluide, hover states eleganti
- **Gerarchia visiva chiara**: Uso di ombre sottili, bordi leggeri, spacing consistente

---

## Sistema di Design (Design Tokens)

### CSS Variables - `cantina-style.css`

Il sistema utilizza variabili CSS centralizzate per garantire coerenza:

```css
:root {
    /* Colori Principali */
    --primary-gold: #C9A961;           /* Accento dorato principale */
    --primary-gold-light: #D4AF37;     /* Variante chiara */
    --primary-gold-dark: #B8955A;      /* Variante scura */
    
    /* Testi */
    --text-dark: #1a1a1a;              /* Testo principale */
    --text-light: #666666;             /* Testo secondario */
    --text-muted: #999999;             /* Testo disabilitato */
    
    /* Background */
    --bg-white: #ffffff;               /* Superficie principale */
    --bg-light: #f8f9fa;               /* Background secondario */
    --bg-lighter: #fefefe;             /* Background terziario */
    
    /* Bordi */
    --border-light: #e9ecef;           /* Bordo standard */
    --border-lighter: #f1f3f4;         /* Bordo sottile */
    
    /* Ombre */
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
    --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.07);
    --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
    
    /* Border Radius */
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 20px;
    
    /* Transizioni */
    --transition: all 0.2s ease;
    
    /* Font */
    --font-primary: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    --font-heading: 'Playfair Display', serif;
    
    /* Stati */
    --success-color: #10b981;
    --warning-color: #f59e0b;
    --error-color: #ef4444;
    --info-color: #3b82f6;
}
```

### Background Body

Il body utilizza un **gradiente sottile** per creare profondità senza essere invasivo:

```css
body {
    background: linear-gradient(135deg, #fefdfb 0%, #f8f6f3 50%, #f1ece6 100%);
}
```

Questo crea un effetto "carta" elegante che evita il bianco piatto.

---

## Struttura Pagina: `cantina_experiences.php`

### 1. Header Fisso (Navigation Bar)

**File**: `views/layouts/cantina-header.php`

Caratteristiche:
- **Fixed position** in alto (z-index: 1000)
- **Altezza**: 70px
- **Background bianco** con bordo inferiore sottile
- **Logo + titolo** a sinistra
- **Menu navigazione** centrale con icone SVG
- **User menu** a destra con dropdown

**Stile Navigation Link**:
```css
.nav-link {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    border-radius: var(--radius-md);
    transition: var(--transition);
}

.nav-link.active {
    background: var(--primary-gold);
    color: white;
}
```

**Badge Notifiche**:
- Badge arancioni (#f97316) per conteggi pending
- Posizionati accanto ai link di navigazione
- Stile minimale con bordo arrotondato

### 2. Container Principale

```css
.cantina-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: var(--spacing-lg);  /* 2rem */
}
```

- **Max-width**: 1400px per evitare layout troppo larghi
- **Centrato** con margin auto
- **Padding responsivo** che si riduce su mobile

### 3. Page Header

```html
<div class="page-header">
    <h1 class="page-title">Modifica Esperienze</h1>
    <p class="page-subtitle">Visualizza e modifica le esperienze</p>
</div>
```

**Stile**:
- **Titolo**: 2.5rem, font-weight 600, letter-spacing -0.02em
- **Sottotitolo**: 1.125rem, colore secondario (#86868b)
- **Spacing**: margin-bottom var(--spacing-xl) (3rem)

### 4. Tab Navigation

**Caratteristiche**:
- **Border-bottom** per separazione visiva
- **Tab attiva**: colore accent (#C9A961) con bordo inferiore colorato
- **Badge** con conteggi (es. prenotazioni pending)
- **Hover state**: cambio colore del testo

```css
.tab-navigation {
    display: flex;
    gap: var(--spacing-md);
    border-bottom: 1px solid var(--color-border);
    margin-bottom: var(--spacing-xl);
}

.tab-link.active {
    color: var(--color-accent);
    border-bottom-color: var(--color-accent);
}
```

### 5. Statistiche (Stats Grid)

**Layout**: Grid responsive con 4 colonne

```css
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: var(--spacing-sm);
    margin-bottom: var(--spacing-lg);
}
```

**Card Statistica**:
- Background bianco
- Border radius medio (12px)
- Ombra sottile
- **Testo centrato**
- **Valore numerico**: 1.5rem, font-weight 600
- **Label**: 0.75rem, colore secondario

**Colori Valori**:
- **Attive**: #10b981 (verde)
- **Nascoste**: #f59e0b (arancione)
- **Inattive**: #ef4444 (rosso)

### 6. Filtri

**Card Filtri**:
```css
.filters-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
}
```

**Form Layout**:
- **Grid responsive**: `repeat(auto-fit, minmax(200px, 1fr))`
- **Input/Select**: 
  - Padding: var(--spacing-sm) var(--spacing-md)
  - Border: 1px solid var(--color-border)
  - Border-radius: var(--radius-md)
  - **Focus state**: bordo accent + box-shadow sottile

**Focus State**:
```css
.filter-input:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}
```

### 7. Grid Esperienze

**Layout**: Grid 4 colonne (responsive)

```css
.experiences-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--spacing-md);
}

/* Responsive */
@media (max-width: 1200px) { grid-template-columns: repeat(3, 1fr); }
@media (max-width: 900px) { grid-template-columns: repeat(2, 1fr); }
@media (max-width: 600px) { grid-template-columns: 1fr; }
```

---

## Experience Card - Design Dettagliato

### Struttura Card

```html
<div class="experience-card status-active">
    <div class="experience-content">
        <div class="experience-header">
            <h3 class="experience-title">Titolo Esperienza</h3>
            <span class="experience-status active">Attiva</span>
        </div>
        <p class="experience-description">Descrizione...</p>
        <div class="experience-meta">
            <span class="experience-type">Degustazione</span>
            <span class="experience-duration">120 min</span>
        </div>
        <div class="experience-price">
            <div class="price">€50.00</div>
            <div class="price-label">per persona</div>
        </div>
        <div class="experience-actions">
            <a href="..." class="btn btn-edit">Modifica</a>
            <a href="..." class="btn btn-primary">Calendario</a>
        </div>
    </div>
</div>
```

### Stile Card Base

```css
.experience-card {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    padding: var(--spacing-sm);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    border-left: 4px solid var(--color-border);  /* Indicatore status */
    transition: var(--transition);
    display: flex;
    flex-direction: column;
    height: 100%;  /* Allineamento uniforme */
}

.experience-card:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);  /* Effetto "lift" */
}
```

### Status-Based Styling

Le card cambiano colore in base allo stato tramite **bordo sinistro** e **gradiente di background**:

```css
/* Attiva */
.experience-card.status-active {
    border-left-color: #10b981;
    background: linear-gradient(to right, rgba(16, 185, 129, 0.08), var(--color-surface));
}

/* Nascosta */
.experience-card.status-hidden {
    border-left-color: #f59e0b;
    background: linear-gradient(to right, rgba(245, 158, 11, 0.08), var(--color-surface));
}

/* Inattiva */
.experience-card.status-inactive {
    border-left-color: #ef4444;
    background: linear-gradient(to right, rgba(239, 68, 68, 0.08), var(--color-surface));
}
```

**Nota**: Il gradiente è **molto sottile** (opacità 0.08) per mantenere eleganza.

### Componenti Interni Card

#### 1. Header (Titolo + Status Badge)

```css
.experience-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--spacing-sm);
    gap: var(--spacing-xs);
}

.experience-title {
    font-size: 0.875rem;
    font-weight: 600;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;  /* Limita a 2 righe */
    -webkit-box-orient: vertical;
    overflow: hidden;
}
```

**Status Badge**:
```css
.experience-status {
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.6875rem;
    font-weight: 600;
    white-space: nowrap;
    flex-shrink: 0;
}

.experience-status.active {
    background: rgba(16, 185, 129, 0.1);
    color: #10b981;
}
```

#### 2. Descrizione

```css
.experience-description {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;  /* Limita a 2 righe */
    -webkit-box-orient: vertical;
    overflow: hidden;
}
```

#### 3. Meta (Tipo + Durata)

```css
.experience-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.75rem;
    flex-wrap: wrap;
}

.experience-type {
    background: var(--color-bg);
    color: var(--color-accent);
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
```

#### 4. Prezzo

```css
.experience-price {
    margin-bottom: var(--spacing-sm);
    padding-top: var(--spacing-sm);
    border-top: 1px solid var(--color-border);  /* Separatore */
}

.price {
    font-size: 1rem;
    font-weight: 600;
    color: var(--color-accent);  /* Dorato */
}

.price-label {
    font-size: 0.625rem;
    color: var(--color-text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
```

#### 5. Azioni (Bottoni)

```css
.experience-actions {
    display: flex;
    gap: 0.375rem;
    margin-top: auto;  /* Spinge in basso */
    padding-top: var(--spacing-sm);
    border-top: 1px solid var(--color-border);
}

.btn {
    padding: 0.375rem 0.625rem;
    border-radius: var(--radius-sm);
    font-size: 0.6875rem;
    font-weight: 500;
    flex: 1;  /* Stesso spazio per entrambi */
    justify-content: center;
}

.btn-primary {
    background: var(--color-accent);
    color: white;
}

.btn-edit {
    background: #3b82f6;
    color: white;
}
```

---

## Principi di Design Utilizzati

### 1. **Spacing System**

Sistema di spacing consistente basato su multipli di 0.5rem:

```css
--spacing-xs: 0.5rem;   /* 8px */
--spacing-sm: 1rem;      /* 16px */
--spacing-md: 1.5rem;    /* 24px */
--spacing-lg: 2rem;      /* 32px */
--spacing-xl: 3rem;      /* 48px */
--spacing-2xl: 4rem;    /* 64px */
```

### 2. **Typography Scale**

- **Titoli pagina**: 2.5rem (40px)
- **Sottotitoli**: 1.125rem (18px)
- **Testo normale**: 0.9375rem (15px)
- **Testo secondario**: 0.75rem (12px)
- **Label/badge**: 0.625rem - 0.6875rem (10-11px)

### 3. **Color Usage**

- **Colore principale**: Usato solo per accenti (bottoni primari, link attivi, prezzi)
- **Stati**: Verde/arancione/rosso usati con opacità bassa per non essere invasivi
- **Background**: Bianco puro per superfici, grigio molto chiaro per sfondi

### 4. **Shadows Hierarchy**

- **shadow-sm**: Per card e elementi base
- **shadow-md**: Per hover states e elevazione
- **shadow-lg**: Per modali e dropdown

### 5. **Border Radius**

- **sm (8px)**: Badge, bottoni piccoli
- **md (12px)**: Card, input, bottoni standard
- **lg (16px)**: Card grandi, sezioni
- **xl (20px)**: Header, modali

### 6. **Transitions**

Tutte le interazioni utilizzano:
```css
--transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
```

Questo crea animazioni **fluide e naturali**.

---

## Responsive Design

### Breakpoints

1. **Desktop**: > 1200px → 4 colonne
2. **Tablet Large**: 900px - 1200px → 3 colonne
3. **Tablet**: 600px - 900px → 2 colonne
4. **Mobile**: < 600px → 1 colonna

### Mobile Adaptations

```css
@media (max-width: 768px) {
    .cantina-container {
        padding: var(--spacing-md);
    }
    
    .page-title {
        font-size: 2rem;
    }
    
    .tab-navigation {
        flex-direction: column;
    }
    
    .tab-link.active {
        border-left-color: var(--color-accent);  /* Cambia da bottom a left */
    }
    
    .filters-form {
        grid-template-columns: 1fr;
    }
    
    .experience-actions {
        flex-direction: column;
    }
}
```

---

## Pattern di Utilizzo

### 1. **Empty State**

Quando non ci sono esperienze:

```html
<div class="empty-state">
    <i class="fas fa-wine-glass empty-icon"></i>
    <h3 class="empty-title">Nessuna esperienza trovata</h3>
    <p class="empty-text">Prova a modificare i filtri di ricerca</p>
</div>
```

**Stile**:
- Icona grande (3rem) con opacità 0.5
- Testo centrato
- Colori secondari

### 2. **Loading State**

Spinner fisso durante il caricamento:

```css
.loading {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.9);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #C9A961;  /* Accento dorato */
    border-radius: 50%;
    animation: spin 1s linear infinite;
}
```

### 3. **Tab Navigation con Badge**

```html
<a href="..." class="tab-link">
    <i class="fas fa-calendar-check"></i>
    <span>Prenotazioni</span>
    <span class="tab-badge" style="background: #f97316; color: white;">
        <?php echo $pending_bookings_count; ?>
    </span>
</a>
```

**Badge Style**:
```css
.tab-badge {
    background: var(--color-bg);
    color: var(--color-text-secondary);
    padding: 0.125rem 0.5rem;
    border-radius: 12px;
    font-size: 0.8125rem;
    font-weight: 600;
    min-width: 20px;
    text-align: center;
}

.tab-link.active .tab-badge {
    background: var(--color-accent);
    color: white;
}
```

---

## Best Practices Identificate

### ✅ Cosa Funziona Bene

1. **Sistema di variabili CSS**: Facilita manutenzione e coerenza
2. **Spacing consistente**: Tutto allineato a multipli di 0.5rem
3. **Hover states eleganti**: Transform + shadow per feedback visivo
4. **Status indicators sottili**: Bordo sinistro + gradiente leggero
5. **Typography hierarchy**: Chiara distinzione tra livelli
6. **Responsive grid**: Adattamento fluido a tutte le risoluzioni
7. **Empty states**: Messaggi chiari quando non ci sono dati

### 🎨 Caratteristiche Apple-Style

1. **Minimalismo**: Solo elementi essenziali
2. **Spazi bianchi**: Generosi padding e margin
3. **Colori sobri**: Palette neutra con accenti dorati
4. **Micro-interazioni**: Transizioni fluide su ogni elemento
5. **Tipografia raffinata**: Font system + serif per titoli
6. **Ombre sottili**: Profondità senza pesantezza
7. **Border radius generosi**: Angoli arrotondati per modernità

---

## File Chiave

1. **`admin/assets/css/cantina-style.css`**: Stile base e variabili
2. **`admin/cantina_experiences.php`**: Pagina principale gestione esperienze
3. **`admin/views/layouts/cantina-header.php`**: Header e navigazione
4. **`admin/calendar.php`**: Calendario con stile simile

---

## Conclusioni

Il layout di gestione esperienze utilizza un **design system ben strutturato** che:

- **Priorizza la leggibilità**: Spazi generosi, contrasti appropriati
- **Mantiene coerenza**: Variabili CSS centralizzate
- **Offre feedback visivo**: Hover states, transizioni, indicatori di stato
- **È responsive**: Adattamento fluido a tutte le risoluzioni
- **Segue principi Apple**: Minimalismo, eleganza, attenzione ai dettagli

Il sistema è **facilmente estendibile** grazie alle variabili CSS e ai pattern riutilizzabili definiti.

