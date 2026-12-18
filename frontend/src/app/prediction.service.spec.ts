import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { PredictionService } from './prediction.service';

describe('PredictionService', () => {
  let svc: PredictionService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    svc = TestBed.inject(PredictionService);
    http = TestBed.inject(HttpTestingController);
  });

  it('stores the token after login', () => {
    svc.login('a@b.com', 'password123').subscribe();
    http.expectOne('/api/login').flush({ token: 't0k', email: 'a@b.com' });
    expect(svc.token()).toBe('t0k');
    expect(svc.email()).toBe('a@b.com');
  });

  it('sends the bearer token when predicting', () => {
    svc.token.set('abc');
    svc.predict({ city: 'Multan' }).subscribe();
    const req = http.expectOne('/api/predict');
    expect(req.request.headers.get('Authorization')).toBe('Bearer abc');
    req.flush({ prediction: 0, task: 'classification' });
  });

  it('clears the session on logout', () => {
    svc.token.set('abc');
    svc.logout();
    expect(svc.token()).toBeNull();
  });
});
