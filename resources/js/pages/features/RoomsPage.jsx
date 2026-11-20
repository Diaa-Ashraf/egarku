import React, { useEffect, useState } from 'react';
import { BedDouble, CheckCircle2, MapPin, ShieldCheck, Users } from 'lucide-react';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAuth } from '../../contexts/AuthContext';
import SkeletonCard from '../../components/ui/SkeletonCard';

export default function RoomsPage() {
    const { user } = useAuth();
    const [rooms, setRooms] = useState([]);
    const [loading, setLoading] = useState(true);
    const [selectedRoom, setSelectedRoom] = useState(null);
    const [applyForm, setApplyForm] = useState({
        move_in_date: new Date(Date.now() + 86400000 * 3).toISOString().slice(0, 10),
        stay_months: 6,
        occupation: '',
        smoker: false,
        has_pets: false,
        gender: 'male',
        message: '',
    });
    const [feedback, setFeedback] = useState('');

    useEffect(() => {
        setLoading(true);
        featuresApi
            .getRooms()
            .then((res) => setRooms(res?.data || []))
            .catch(() => setRooms([]))
            .finally(() => setLoading(false));
    }, []);

    const handleApply = async (e) => {
        e.preventDefault();
        if (!user || !selectedRoom) return;
        try {
            const res = await featuresApi.applyToRoom(selectedRoom.id, applyForm);
            setFeedback(`تم إرسال طلبك بنجاح! نسبة التوافق: ${res?.data?.compatibility_score ?? 100}%`);
            setSelectedRoom(null);
        } catch (err) {
            setFeedback(err?.response?.data?.message || 'تعذر إرسال الطلب.');
        }
    };

    return (
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="rounded-2xl bg-[#0F5132] p-6 text-white">
                <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-bold text-[#FDE68A]">
                    <ShieldCheck className="h-3.5 w-3.5" />
                    بضمان منصة إيجاركو
                </span>
                <h1 className="mt-2 text-2xl font-extrabold sm:text-3xl">سوق إيجار بالغرفة</h1>
                <p className="mt-1 text-sm text-emerald-100">
                    غرف خاصة ومشتركة للطلبة والموظفين مع حساب نسبة التوافق وإصدار عقد إلكتروني موثق.
                </p>
            </div>

            {feedback && (
                <div className="mt-4 flex items-center gap-2 rounded-xl bg-[#E8F5EE] px-4 py-3 text-sm font-bold text-[#0F5132]">
                    <CheckCircle2 className="h-4 w-4" />
                    <span>{feedback}</span>
                </div>
            )}

            <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {loading
                    ? Array.from({ length: 6 }).map((_, i) => <SkeletonCard key={i} />)
                    : rooms.map((room) => (
                          <div key={room.id} className="flex flex-col rounded-2xl border border-[#E5E7EB] bg-white p-5">
                              <div className="flex items-start justify-between gap-2">
                                  <h3 className="text-base font-extrabold text-[#18181B]">
                                      {room.ad?.title || 'غرفة للإيجار'}
                                  </h3>
                                  <span className="rounded-lg bg-[#E8F5EE] px-2.5 py-1 text-xs font-bold text-[#0F5132]">
                                      {room.room_type}
                                  </span>
                              </div>
                              <p className="mt-2 text-xl font-extrabold text-[#0F5132] tabular-nums">
                                  {Number(room.monthly_rent || 0).toLocaleString('ar-EG')} <span className="text-xs font-semibold text-zinc-500">ج.م / شهر</span>
                              </p>
                              <div className="mt-3 flex flex-wrap gap-3 text-xs text-zinc-600">
                                  <span className="inline-flex items-center gap-1">
                                      <BedDouble className="h-3.5 w-3.5 text-[#D97706]" />
                                      {room.bed_count} سرير
                                  </span>
                                  <span className="inline-flex items-center gap-1">
                                      <Users className="h-3.5 w-3.5 text-[#D97706]" />
                                      أقل مدة {room.min_stay_months} شهر
                                  </span>
                                  {room.ad?.area?.name && (
                                      <span className="inline-flex items-center gap-1">
                                          <MapPin className="h-3.5 w-3.5 text-[#D97706]" />
                                          {room.ad.area.name}
                                      </span>
                                  )}
                              </div>
                              <button
                                  type="button"
                                  onClick={() => setSelectedRoom(room)}
                                  className="mt-5 rounded-xl bg-[#0F5132] py-2.5 text-sm font-bold text-white transition hover:bg-[#0B3E26]"
                              >
                                  تقديم طلب سكن
                              </button>
                          </div>
                      ))}
            </div>

            {selectedRoom && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <form onSubmit={handleApply} className="w-full max-w-md space-y-3 rounded-2xl bg-white p-6 shadow-xl">
                        <h3 className="text-lg font-extrabold text-[#18181B]">طلب استئجار غرفة</h3>
                        <input
                            type="date"
                            required
                            value={applyForm.move_in_date}
                            onChange={(e) => setApplyForm({ ...applyForm, move_in_date: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm"
                        />
                        <input
                            type="number"
                            min={1}
                            required
                            placeholder="مدة الإقامة بالأشهر"
                            value={applyForm.stay_months}
                            onChange={(e) => setApplyForm({ ...applyForm, stay_months: Number(e.target.value) })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm"
                        />
                        <input
                            type="text"
                            placeholder="المهنة / الدراسة"
                            value={applyForm.occupation}
                            onChange={(e) => setApplyForm({ ...applyForm, occupation: e.target.value })}
                            className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm"
                        />
                        <div className="flex gap-4 text-xs font-bold">
                            <label className="flex items-center gap-1.5">
                                <input
                                    type="checkbox"
                                    checked={applyForm.smoker}
                                    onChange={(e) => setApplyForm({ ...applyForm, smoker: e.target.checked })}
                                />
                                مدخن
                            </label>
                            <label className="flex items-center gap-1.5">
                                <input
                                    type="checkbox"
                                    checked={applyForm.has_pets}
                                    onChange={(e) => setApplyForm({ ...applyForm, has_pets: e.target.checked })}
                                />
                                لدي حيوان أليف
                            </label>
                        </div>
                        <textarea
                            rows={2}
                            placeholder="رسالة قصيرة للمضيف..."
                            value={applyForm.message}
                            onChange={(e) => setApplyForm({ ...applyForm, message: e.target.value })}
                            className="w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] p-3 text-sm"
                        />
                        <div className="flex gap-2 pt-2">
                            <button type="submit" className="flex-1 rounded-xl bg-[#0F5132] py-2.5 text-sm font-bold text-white">
                                إرسال الطلب
                            </button>
                            <button type="button" onClick={() => setSelectedRoom(null)} className="rounded-xl border border-[#E5E7EB] px-4 py-2.5 text-sm font-bold">
                                إلغاء
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </div>
    );
}
