import { Head, Link, useForm } from "@inertiajs/react";
import { ArrowLeft, KeyRound } from "lucide-react";

const field = "mt-2 w-full rounded-xl border border-slate-700 bg-slate-900 px-3 py-2.5 text-sm text-white focus:border-blue-500 focus:ring-blue-500";

export default function ForgotPassword() {
  const form = useForm({ username: "", recovery_code: "", password: "", password_confirmation: "" });

  return <main className="flex min-h-screen items-center justify-center bg-slate-900 p-4 text-slate-100">
    <Head title="Lupa Kata Sandi - Sumber PVC" />
    <section className="w-full max-w-md space-y-5 rounded-2xl border border-slate-700 bg-slate-800/70 p-5 shadow-xl sm:p-8">
      <Link href={route("login")} className="inline-flex items-center gap-1 text-xs font-semibold text-blue-300"><ArrowLeft size={14} /> Kembali ke login</Link>
      <header>
        <div className="mb-3 inline-flex rounded-lg bg-blue-600/20 p-2 text-blue-300"><KeyRound size={21} /></div>
        <h1 className="text-xl font-bold">Lupa Kata Sandi</h1>
        <p className="mt-2 text-sm text-slate-300">Hubungi Admin untuk meminta kode pemulihan. Kode berlaku 30 menit dan hanya bisa digunakan sekali.</p>
      </header>
      <form className="space-y-4" onSubmit={event => {
        event.preventDefault();
        form.post(route("password.recover"), { onError: () => form.reset("password", "password_confirmation") });
      }}>
        <label className="block text-xs font-semibold" htmlFor="recovery-username">Username
          <input id="recovery-username" required autoComplete="username" maxLength={255} className={field} value={form.data.username}
            onChange={event => form.setData("username", event.target.value)} />
        </label>
        <label className="block text-xs font-semibold" htmlFor="recovery-code">Kode pemulihan
          <input id="recovery-code" required autoComplete="one-time-code" autoCapitalize="characters" spellCheck={false} maxLength={80} className={field}
            value={form.data.recovery_code} onChange={event => form.setData("recovery_code", event.target.value)} />
        </label>
        <label className="block text-xs font-semibold" htmlFor="recovery-password">Kata sandi baru
          <input id="recovery-password" type="password" required minLength={8} maxLength={72} autoComplete="new-password" className={field}
            value={form.data.password} onChange={event => form.setData("password", event.target.value)} />
        </label>
        <label className="block text-xs font-semibold" htmlFor="recovery-confirm">Konfirmasi kata sandi baru
          <input id="recovery-confirm" type="password" required minLength={8} maxLength={72} autoComplete="new-password" className={field}
            value={form.data.password_confirmation} onChange={event => form.setData("password_confirmation", event.target.value)} />
        </label>
        {Object.entries(form.errors).map(([key, error]) => <p key={key} role="alert" className="text-xs text-rose-300">{error}</p>)}
        <button disabled={form.processing} className="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-500 disabled:opacity-50">
          {form.processing ? "Memproses…" : "Simpan Kata Sandi Baru"}
        </button>
      </form>
    </section>
  </main>;
}
