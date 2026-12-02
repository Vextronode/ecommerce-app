import React from "react";
import parigiMerchantImg from "@/assets/images/parigi_merchant.png";

interface MerchantAuthHeroProps {
    badgeText: string;
}

export default function MerchantAuthHero({ badgeText }: MerchantAuthHeroProps) {
    return (
        <div className="hidden lg:flex bg-linear-to-br from-orange-100 via-orange-50/70 to-white p-6 lg:p-8 xl:p-11 flex-col justify-between relative overflow-hidden border-r border-orange-100">
            <div className="absolute -top-20 -left-20 w-64 h-64 bg-brand-orange/10 rounded-full blur-3xl pointer-events-none" />
            <div className="absolute -bottom-24 -right-12 w-72 h-72 bg-amber-200/25 rounded-full blur-3xl pointer-events-none" />

            <div className="relative z-10">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <h2 className="text-2xl xl:text-3xl font-black text-brand-indigo-merchant tracking-tight">
                            Cibenda<span className="text-brand-orange">Mart</span>
                        </h2>
                        <p className="text-xs font-semibold text-brand-indigo-merchant/75 mt-0.5">
                            Portal Mitra Pedagang
                        </p>
                    </div>
                    <div className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/90 border border-orange-200/80 text-xs font-bold text-brand-indigo-merchant shadow-2xs shrink-0">
                        <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                        <span>{badgeText}</span>
                    </div>
                </div>

                <div className="mt-5 xl:mt-8">
                    <h1 className="text-2xl lg:text-[1.75rem] xl:text-4xl font-extrabold text-brand-indigo-merchant leading-tight max-w-xl">
                        Kelola Toko &amp; Hasil Bumi Anda Dalam Satu Tempat
                    </h1>
                    <p className="text-xs sm:text-sm xl:text-base text-slate-600 font-medium mt-2.5 xl:mt-3.5 leading-relaxed max-w-xl">
                        Pantau stok Hasil Tani, Kebun, &amp; Laut harian, serta jangkau ribuan pelanggan CibendaMart dengan mudah.
                    </p>
                </div>

                <div className="mt-5 xl:mt-7 space-y-2.5 max-w-lg">
                    <div className="flex items-center gap-3 px-4 py-2.5 xl:px-5 xl:py-3.5 rounded-2xl bg-white/85 border border-orange-200/70 text-brand-indigo-merchant font-bold text-xs xl:text-sm shadow-xs">
                        <span className="w-2 h-2 rounded-full bg-brand-orange shrink-0" />
                        <span>Pantau Penjualan &amp; Pesanan Realtime</span>
                    </div>
                    <div className="flex items-center gap-3 px-4 py-2.5 xl:px-5 xl:py-3.5 rounded-2xl bg-white/85 border border-orange-200/70 text-brand-indigo-merchant font-bold text-xs xl:text-sm shadow-xs">
                        <span className="w-2 h-2 rounded-full bg-brand-orange shrink-0" />
                        <span>Dipercaya 500+ Mitra Pedagang Lokal</span>
                    </div>
                </div>
            </div>

            <div className="relative z-10 mt-4 xl:mt-6 flex justify-end items-end w-full">
                <div className="w-44 lg:w-48 xl:w-64 2xl:w-72 drop-shadow-xl transition-transform hover:scale-105 duration-300">
                    <img
                        src={parigiMerchantImg}
                        alt="Logo Mitra Pedagang Parigi CibendaMart"
                        className="w-full h-auto object-contain"
                    />
                </div>
            </div>
        </div>
    );
}
