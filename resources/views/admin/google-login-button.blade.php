@if(filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
  <div style="margin-top:1rem;text-align:center">
    <div style="display:flex;align-items:center;gap:.75rem;color:#8a817a;font-size:.8rem;margin-bottom:.9rem"><span style="flex:1;height:1px;background:#e4dfd8"></span>or<span style="flex:1;height:1px;background:#e4dfd8"></span></div>
    <a href="{{ route('admin.google.redirect') }}" style="display:flex;align-items:center;justify-content:center;gap:.6rem;width:100%;box-sizing:border-box;padding:.6rem 1rem;border:1px solid #d6cfc6;border-radius:.5rem;background:#fff;color:#2b2622;text-decoration:none;font-weight:500">
      <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.5l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6C12.3 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4 7.1-10 7.1-17.5z"/><path fill="#FBBC05" d="M10.4 28.8c-.5-1.4-.8-2.9-.8-4.8s.3-3.3.8-4.8l-7.8-6C.9 16.5 0 20.1 0 24s.9 7.5 2.6 10.8l7.8-6z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.5-5.8c-2.1 1.4-4.8 2.3-8.4 2.3-6.3 0-11.7-4.2-13.6-9.9l-7.8 6C6.5 42.6 14.6 48 24 48z"/></svg>
      Continue with Google
    </a>
  </div>
@endif
