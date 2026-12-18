import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { FEATURES, SAMPLES, Feature } from './feature-schema';
import { PredictionService, PredictionResponse, CatalogResponse } from './prediction.service';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [FormsModule],
  templateUrl: './app.html',
  styleUrl: './app.css',
})
export class App {
  readonly fields = FEATURES;
  readonly samples = SAMPLES;
  readonly groups: { name: string; fields: Feature[] }[] = [];
  readonly svc = inject(PredictionService);
  catalog = signal<CatalogResponse | null>(null);
  authEmail = '';
  authPassword = '';
  authMessage = signal('');

  values: Record<string, string | number | null> = {};
  loading = signal(false);
  error = signal('');
  result = signal<PredictionResponse | null>(null);

  private api = this.svc;

  constructor() {
    for (const field of this.fields) {
      this.values[field.name] = null;
      let g = this.groups.find(x => x.name === field.group);
      if (!g) { g = { name: field.group, fields: [] }; this.groups.push(g); }
      g.fields.push(field);
    }
    this.api.cities().subscribe({
      next: c => this.catalog.set(c),
      error: () => this.authMessage.set('Could not load the city catalog from the PHP API.'),
    });
  }

  register() {
    this.api.register(this.authEmail, this.authPassword).subscribe({
      next: () => this.authMessage.set('Registered. Now click Log in.'),
      error: err => this.authMessage.set(err.error?.error || 'Registration failed'),
    });
  }

  login() {
    this.api.login(this.authEmail, this.authPassword).subscribe({
      next: () => this.authMessage.set(''),
      error: err => this.authMessage.set(err.error?.error || 'Login failed'),
    });
  }

  logout() { this.api.logout(); this.result.set(null); }

  trackField(_index: number, field: Feature) { return field.name; }

  loadSample(index: number) {
    const sample = this.samples[index];
    for (const field of this.fields) this.values[field.name] = sample.values[field.name] ?? null;
    this.error.set(''); this.result.set(null);
  }

  clearForm() {
    for (const field of this.fields) this.values[field.name] = null;
    this.error.set(''); this.result.set(null);
  }

  percent(p?: number | null) { return p == null ? '' : (p * 100).toFixed(1) + '%'; }

  submit() {
    this.error.set(''); this.result.set(null);
    if (!this.api.token()) {
      this.error.set('Please log in first.');
      return;
    }
    const payload: Record<string, string | number> = {};
    for (const field of this.fields) {
      const value = this.values[field.name];
      if (value === null || value === '') {
        this.error.set(`Enter a value for ${field.label}`); return;
      }
      if (field.kind === 'number') {
        const numeric = Number(value);
        if (!Number.isFinite(numeric)) {
          this.error.set(`Invalid number for ${field.label}`); return;
        }
        if ((field.min !== undefined && numeric < field.min) ||
            (field.max !== undefined && numeric > field.max)) {
          this.error.set(`Out-of-range value for ${field.label}`); return;
        }
        payload[field.name] = numeric;
      } else {
        payload[field.name] = String(value);
      }
    }
    this.loading.set(true);
    this.api.predict(payload).subscribe({
      next: result => { this.result.set(result); this.loading.set(false); },
      error: err => {
        this.error.set(`API error ${err.status || ''}: ` +
          (err.error?.error || err.message || 'Check the PHP/ML containers'));
        this.loading.set(false);
      },
    });
  }
}
