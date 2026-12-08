import { useEffect, useState, type FormEvent } from "react";
import { Head, Link, router, useForm } from "@inertiajs/react";
import { Shield, Key, AlertTriangle } from "lucide-react";

type LoginGuard = {
  username: string;
  waitSeconds: number;
  requiresCaptcha: boolean;
  captcha: { id: string; image: string } | null;
};

export default function Login({ status, guard, showDemoAccounts, canResetPassword }: { status?: string; guard: LoginGuard; showDemoAccounts?: boolean; canResetPassword?: boolean }) {
  const { data, setData, post, processing, errors, reset, transform, clearErrors } = useForm({
    username: guard.username,
    password: "",
    remember: false,
    captcha: "",
    captcha_id: "",
  });
  const [remaining, setRemaining] = useState(guard.waitSeconds);
  const [refreshing, setRefreshing] = useState(false);
  const sameUsername = data.username.trim().toLowerCase() === guard.username.trim().toLowerCase();
  const wait = sameUsername ? remaining : 0;
  const challenge = sameUsername && guard.requiresCaptcha ? guard.captcha : null;

  useEffect(() => {
    setRemaining(guard.waitSeconds);
    if (!guard.waitSeconds) return;
    const endsAt = Date.now() + guard.waitSeconds * 1000;
    const timer = window.setInterval(() => {
      const seconds = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
      setRemaining(seconds);
      if (!seconds) window.clearInterval(timer);
    }, 250);
    return () => window.clearInterval(timer);
  }, [guard]);

  const submit = (e: FormEvent) => {
    e.preventDefault();
    if (wait > 0 || refreshing) return;
    transform(values => ({ ...values, captcha_id: challenge?.id ?? "", captcha: challenge ? values.captcha : "" }));
    post(route("login"), {
      onFinish: () => reset("password", "captcha"),
    });
  };

  const newCaptcha = () => {
    setRefreshing(true);
    setData("captcha", "");
    clearErrors("captcha", "captcha_id");
    router.reload({ only: ["guard"], onFinish: () => setRefreshing(false) });
  };

  return (
    <div className="min-h-screen bg-slate-900 flex flex-col justify-center py-12 sm:px-6 lg:px-8 relative overflow-hidden font-sans">
      
      {/* Decorative background shapes */}
      <div className="absolute top-0 left-0 w-96 h-96 bg-blue-600/10 rounded-full blur-3xl pointer-events-none -translate-x-1/2 -translate-y-1/2" />
      <div className="absolute bottom-0 right-0 w-96 h-96 bg-indigo-600/10 rounded-full blur-3xl pointer-events-none translate-x-1/2 translate-y-1/2" />

      <Head title="Log In - Sistem Informasi Sumber PVC Outsole Tali Jepit" />

      <div className="sm:mx-auto sm:w-full sm:max-w-md relative z-10 text-center space-y-3">
        <div className="w-12 h-12 rounded-xl bg-blue-600 flex items-center justify-center mx-auto shadow-lg shadow-blue-500/20">
          <span className="text-white text-base font-black">SP</span>
        </div>
        <h2 className="text-xl sm:text-2xl font-black text-white tracking-tight">
          Sistem Informasi Operasional
        </h2>
        <p className="text-slate-400 text-xs sm:text-sm font-semibold uppercase tracking-widest">
          Sumber PVC Outsole Tali Jepit
        </p>
      </div>

      <div className="mt-8 sm:mx-auto sm:w-full sm:max-w-md relative z-10 px-4 sm:px-0">
        <div className="bg-slate-800/60 backdrop-blur-xl border border-slate-700/65 py-8 px-6 sm:px-10 rounded-2xl shadow-2xl space-y-6">
          
          {status && (
            <div className="text-xs text-green-400 font-bold bg-green-950/30 border border-green-800/40 p-3 rounded-lg text-center">
              {status}
            </div>
          )}

          {errors.username && (
            <div className="text-xs text-rose-400 font-bold bg-rose-950/30 border border-rose-800/40 p-3 rounded-lg flex items-center gap-2">
              <AlertTriangle size={14} className="flex-shrink-0" />
              <span>{errors.username}</span>
            </div>
          )}

          <form onSubmit={submit} className="space-y-4">
            {/* Username */}
            <div className="flex flex-col gap-1.5">
              <label htmlFor="login-username" className="text-[10px] font-bold text-slate-400 uppercase tracking-widest flex items-center gap-1.5">
                <Shield size={12} />
                Username Login
              </label>
              <input
                id="login-username"
                autoComplete="username"
                type="text"
                required
                autoFocus
                placeholder="Masukkan username sistem..."
                value={data.username}
                onChange={(e) => setData("username", e.target.value)}
                className="w-full px-3.5 py-2.5 bg-slate-900 border border-slate-700/80 rounded-xl text-xs font-semibold text-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all outline-none"
              />
            </div>

            {/* Password */}
            <div className="flex flex-col gap-1.5">
              <label htmlFor="login-password" className="text-[10px] font-bold text-slate-400 uppercase tracking-widest flex items-center gap-1.5">
                <Key size={12} />
                Kata Sandi
              </label>
              <input
                id="login-password"
                autoComplete="current-password"
                type="password"
                required
                placeholder="Masukkan kata sandi..."
                value={data.password}
                onChange={(e) => setData("password", e.target.value)}
                className="w-full px-3.5 py-2.5 bg-slate-900 border border-slate-700/80 rounded-xl text-xs font-semibold text-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all outline-none"
              />
              {errors.password && <span className="text-[10px] text-rose-500">{errors.password}</span>}
            </div>

            {wait > 0 && (
              <div role="status" className="rounded-xl border border-amber-700/60 bg-amber-950/40 p-3 text-xs text-amber-100">
                Coba lagi dalam <strong>{wait} detik</strong>. Setelah itu, masukkan kode CAPTCHA.
              </div>
            )}

            {challenge && wait === 0 && (
              <div className="space-y-2 rounded-xl border border-slate-700 p-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <label htmlFor="login-captcha" className="text-xs font-semibold text-slate-200">Kode CAPTCHA</label>
                  <button type="button" onClick={newCaptcha} disabled={refreshing} className="text-xs font-semibold text-blue-300 hover:underline disabled:opacity-50">
                    Muat kode baru
                  </button>
                </div>
                <img width={190} height={60} src={challenge.image} alt="Gambar kode CAPTCHA" className="rounded-lg" />
                <input id="login-captcha" type="text" required autoComplete="off" autoCapitalize="characters" spellCheck={false}
                  maxLength={6} value={data.captcha} onChange={event => setData("captcha", event.target.value)}
                  placeholder="Masukkan 6 karakter" className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs font-semibold uppercase text-white" />
                {(errors.captcha || errors.captcha_id) && <p role="alert" className="text-xs text-rose-300">{errors.captcha || errors.captcha_id}</p>}
              </div>
            )}

            {/* Remember Me */}
            <div className="flex items-center">
              <input
                id="remember_me"
                name="remember"
                type="checkbox"
                checked={data.remember}
                onChange={(e) => setData("remember", e.target.checked)}
                className="h-4 w-4 rounded border-slate-700 bg-slate-900 text-blue-600 focus:ring-blue-500 focus:ring-offset-slate-900"
              />
              <label htmlFor="remember_me" className="ml-2 block text-xs font-semibold text-slate-400 select-none cursor-pointer">
                Ingat Sesi Masuk Saya
              </label>
            </div>

            {canResetPassword && <div className="text-right">
              <Link href={route("password.request")} className="text-xs font-semibold text-blue-300 hover:underline">Lupa Kata Sandi?</Link>
            </div>}

            {/* Submit */}
            <div className="pt-2">
              <button
                type="submit"
                disabled={processing || refreshing || wait > 0}
                className="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-slate-900 focus:ring-blue-500 transition-colors shadow-lg shadow-blue-500/20 disabled:opacity-50 cursor-pointer"
              >
                {processing ? "Memproses..." : wait > 0 ? "Tunggu " + wait + " detik" : "Masuk ke Sistem"}
              </button>
            </div>

          </form>
          {showDemoAccounts && (
            <section aria-labelledby="demo-accounts-heading" className="rounded-xl border border-slate-700 bg-slate-900/60 px-4 py-3 text-xs text-slate-300">
              <h3 id="demo-accounts-heading" className="text-sm font-semibold text-slate-100">Akun demo</h3>
              <dl className="mt-3 grid grid-cols-[minmax(0,1fr)_auto] gap-x-3 gap-y-2">
                {[["Administrator", "admin"], ["HR / Keuangan", "hr"], ["Staf Gudang", "warehouse"], ["Pimpinan", "leader"]].map(([role, username]) =>
                  <div className="contents" key={username}>
                    <dt>{role}</dt>
                    <dd className="font-mono font-semibold text-blue-300">{username}</dd>
                  </div>)}
              </dl>
              <p className="mt-3 border-t border-slate-700 pt-3">Kata sandi awal akun demo: <code className="font-semibold text-blue-300">password</code></p>
            </section>
          )}

        </div>
      </div>
    </div>
  );
}
