import React, { useEffect, useState } from 'react';
import { Bell, Heart, Lock, LogOut, Settings, User } from 'lucide-react';
import { authApi } from '../../api/modules/authApi';
import { adsApi } from '../../api/modules/adsApi';
import { useAuth } from '../../contexts/AuthContext';
import AdCard from '../../components/ui/AdCard';

export default function ClientProfilePage() {
    const { user, logout, refreshMe } = useAuth();
    const [tab, setTab] = useState('account');
    const [savedAds, setSavedAds] = useState([]);
    const [notifications, setNotifications] = useState([]);
    const [form, setForm] = useState({ name: user?.name || '', phone: user?.phone || '' });
    const [pwdForm, setPwdForm] = useState({ current_password: '', password: '', password_confirmation: '' });
    const [msg, setMsg] = useState('');

    useEffect(() => {
        if (user) {
            setForm({ name: user.name || '', phone: user.phone || '' });
        }
    }, [user]);

    useEffect(() => {
        if (tab === 'saved') {
            adsApi.savedAds().then((res) => setSavedAds(res?.data || [])).catch(() => {});
        } else if (tab === 'notifications') {
            authApi.getNotifications().then((res) => setNotifications(res?.data || [])).catch(() => {});
        }
    }, [tab]);

    const handleSaveProfile = async (e) => {
        e.preventDefault();
        try {
            await authApi.updateProfile(form);
            await refreshMe();
            setMsg('تم حفظ التعديلات بنجاح.');
        } catch {
            setMsg('تعذر تحديث البيانات.');
        }
    };

    const handlePasswordUpdate = async (e) => {
        e.preventDefault();
        try {
            await authApi.updatePassword(pwdForm);
            setPwdForm({ current_password: '', password: '', password_confirmation: '' });
            setMsg('تم تحديث كلمة المرور بنجاح.');
        } catch (err) {
            setMsg(err?.response?.data?.message || 'تعذر تحديث كلمة المرور.');
        }
    };

    return (
        <div>
            <div className="bg-[#0F5132] py-10 text-center text-white">
                <h1 className="text-2xl font-extrabold sm:text-3xl">الملف الشخصي</h1>
            </div>

            <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <aside className="rounded-2xl border border-[#E5E7EB] bg-white p-4 lg:col-span-3">
                        <div className="mb-4 border-b border-zinc-100 pb-4">
                            <p className="text-base font-extrabold">{user?.name}</p>
                            <p className="text-xs text-zinc-500">{user?.email}</p>
                        </div>
                        <nav className="space-y-1">
                            {[
                                { id: 'account', label: 'حسابي', icon: User },
                                { id: 'saved', label: 'المحفوظات', icon: Heart },
                                { id: 'notifications', label: 'الرسائل والإشعارات', icon: Bell },
                                { id: 'settings', label: 'الإعدادات والأمان', icon: Settings },
                            ].map((item) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => { setTab(item.id); setMsg(''); }}
                                    className={`flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-bold transition ${
                                        tab === item.id ? 'bg-[#E8F5EE] text-[#0F5132]' : 'text-zinc-600 hover:bg-zinc-50'
                                    }`}
                                >
                                    <item.icon className="h-4 w-4" />
                                    {item.label}
                                </button>
                            ))}
                            <button
                                type="button"
                                onClick={logout}
                                className="flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-bold text-rose-600 hover:bg-rose-50"
                            >
                                <LogOut className="h-4 w-4" />
                                تسجيل الخروج
                            </button>
                        </nav>
                    </aside>

                    <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6 lg:col-span-9">
                        {msg && <div className="mb-4 rounded-xl bg-[#E8F5EE] px-4 py-2.5 text-xs font-bold text-[#0F5132]">{msg}</div>}

                        {tab === 'account' && (
                            <form onSubmit={handleSaveProfile} className="max-w-lg space-y-4">
                                <h2 className="text-xl font-extrabold">المعلومات الشخصية</h2>
                                <input type="text" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" placeholder="الاسم" />
                                <input type="tel" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" placeholder="رقم الهاتف" />
                                <button type="submit" className="rounded-xl bg-[#0F5132] px-6 py-2.5 text-sm font-bold text-white">حفظ التعديلات</button>
                            </form>
                        )}

                        {tab === 'saved' && (
                            <div>
                                <h2 className="mb-4 text-xl font-extrabold">المحفوظات</h2>
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    {savedAds.map((ad, idx) => <AdCard key={ad.id} ad={ad} index={idx} />)}
                                </div>
                            </div>
                        )}

                        {tab === 'notifications' && (
                            <div className="space-y-3">
                                <div className="flex items-center justify-between">
                                    <h2 className="text-xl font-extrabold">الرسائل والإشعارات</h2>
                                    <button
                                        type="button"
                                        onClick={() => authApi.markAllRead().then(() => setMsg('تم تحديد الكل كمقروء.'))}
                                        className="text-xs font-bold text-[#0F5132] hover:underline"
                                    >
                                        تحديد الكل كمقروء
                                    </button>
                                </div>
                                {notifications.map((n) => (
                                    <div key={n.id} className="rounded-xl border border-zinc-100 bg-[#FAF9F6] p-3.5 text-sm">
                                        <p className="font-bold">{n.title}</p>
                                        <p className="mt-0.5 text-xs text-zinc-600">{n.body}</p>
                                    </div>
                                ))}
                            </div>
                        )}

                        {tab === 'settings' && (
                            <form onSubmit={handlePasswordUpdate} className="max-w-lg space-y-4">
                                <h2 className="flex items-center gap-2 text-xl font-extrabold">
                                    <Lock className="h-5 w-5 text-[#0F5132]" />
                                    الأمان وكلمة المرور
                                </h2>
                                <input type="password" required placeholder="كلمة المرور الحالية" value={pwdForm.current_password} onChange={(e) => setPwdForm({ ...pwdForm, current_password: e.target.value })} className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                                <input type="password" required placeholder="كلمة المرور الجديدة" value={pwdForm.password} onChange={(e) => setPwdForm({ ...pwdForm, password: e.target.value })} className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                                <input type="password" required placeholder="تأكيد كلمة المرور الجديدة" value={pwdForm.password_confirmation} onChange={(e) => setPwdForm({ ...pwdForm, password_confirmation: e.target.value })} className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm" />
                                <button type="submit" className="rounded-xl bg-[#0F5132] px-6 py-2.5 text-sm font-bold text-white">تحديث كلمة المرور</button>
                            </form>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
