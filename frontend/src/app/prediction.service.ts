import { Injectable, inject, signal } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Observable, tap } from 'rxjs';

export interface PredictionResponse {
  prediction: string | number;
  task: string;
  label?: string;
  rain_probability?: number | null;
  probabilities?: number[];
  disclaimer?: string;
}

export interface CityInfo {
  id: string;
  name: string;
  test_rows: number;
  rain_day_rate: number;
  test_roc_auc: number;
}

export interface CatalogResponse {
  model: { algorithm: string; test_accuracy: number; test_roc_auc: number; test_f1: number };
  cities: CityInfo[];
}

export interface LoginResponse {
  token: string;
  email: string;
}

/** Talks to the PHP REST API (all routes are under /api). */
@Injectable({ providedIn: 'root' })
export class PredictionService {
  private http = inject(HttpClient);

  /** Bearer token of the logged-in user (null when logged out). */
  readonly token = signal<string | null>(null);
  readonly email = signal<string | null>(null);

  register(email: string, password: string): Observable<{ message: string }> {
    return this.http.post<{ message: string }>('/api/register', { email, password });
  }

  login(email: string, password: string): Observable<LoginResponse> {
    return this.http.post<LoginResponse>('/api/login', { email, password }).pipe(
      tap(res => {
        this.token.set(res.token);
        this.email.set(res.email);
      }),
    );
  }

  logout(): void {
    this.token.set(null);
    this.email.set(null);
  }

  cities(): Observable<CatalogResponse> {
    return this.http.get<CatalogResponse>('/api/cities');
  }

  predict(payload: Record<string, string | number>): Observable<PredictionResponse> {
    const headers = new HttpHeaders({ Authorization: `Bearer ${this.token() ?? ''}` });
    return this.http.post<PredictionResponse>('/api/predict', payload, { headers });
  }
}
