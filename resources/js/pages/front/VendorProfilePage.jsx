import React, { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import { BadgeCheck, ShieldCheck, Star } from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';

export default function VendorProfilePage() {
    const { id } = useParams();
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        setLoading(true);
        publicApi
            .getVendor(id)
            .then((res) => setData(res?.data || null))
            .catch(() => setData(null))
            .finally(() => setLoading(false));
    }, [id]);

    if (loading) {
        return (
            <div className="mx-auto max-w-7xl px-4 py-10 grid grid-cols-1 gap-5 sm:grid-cols-3">
                <SkeletonCard /><SkeletonCard /><SkeletonCard />
            </div>
        );
    }

    const vendor = data?.vendor || data;
    const ads = data?.ads?.data || data?.ads || [];

    return (
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div className="rounded-2xl border border-[#E5E7EB] bg-white p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2">
                            <h1 className="text-2xl font-extrabold text-[#18181B]">
                                {vendor?.display_name || 'ملف المعلن'}
                            </h1>
                            {vendor?.is_verified && <BadgeCheck className="h-5 w-5 text-[#19326A]" />}
                        </div>
                        {vendor?.is_direct_owner_verified && (
                            <span className="mt-2 inline-flex items-center gap-1 rounded-full bg-[#EEF2FA] px-3 py-1 text-xs font-bold text-[#19326A]">
                                <ShieldCheck className="h-3.5 w-3.5" />
                                مالك مباشر موثق
                            </span>
                        )}
                    </div>
                    <div className="flex gap-4 text-center tabular-nums">
                        <div className="rounded-xl bg-[#F8F9FC] px-4 py-2">
                            <p className="text-lg font-extrabold text-[#19326A]">{ads.length}</p>
                            <p className="text-xs text-zinc-500">إعلان</p>
                        </div>
                        <div className="rounded-xl bg-[#F8F9FC] px-4 py-2">
                            <p className="flex items-center justify-center gap-1 text-lg font-extrabold text-[#E68A2E]">
                                <Star className="h-4 w-4 fill-current" />
                                {vendor?.rating || '4.8'}
                            </p>
                            <p className="text-xs text-zinc-500">التقييم</p>
                        </div>
                    </div>
                </div>
            </div>

            <h2 className="mt-8 text-xl font-extrabold text-[#18181B]">إعلانات المعلن</h2>
            <div className="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                {ads.map((ad, idx) => (
                    <AdCard key={ad.id} ad={ad} index={idx} />
                ))}
            </div>
        </div>
    );
}
