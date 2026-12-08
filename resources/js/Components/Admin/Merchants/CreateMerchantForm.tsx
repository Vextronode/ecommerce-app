import React from "react";
import { Link } from "@inertiajs/react";
import { Eye, EyeOff, Sparkles, AlertCircle, ShieldCheck } from "lucide-react";
import PasswordStrengthMeter from "./PasswordStrengthMeter";
import {
    useCreateMerchantForm,
    ApplicationInitialData,
} from "@/Hooks/Admin/useCreateMerchantForm";

interface Props {
    application?: ApplicationInitialData | null;
}

export default function CreateMerchantForm({ application }: Props) {
    const {
        data,
        setData,
        errors,
        fieldErrors,
        processing,
        showPassword,
        setShowPassword,
        handleMerchantNameChange,
        handleOwnerNameChange,
        handleNikChange,
        handleUsernameChange,
        handlePhoneChange,
        handleGeneratePassword,
        handleBlur,
        handleSubmit,
    } = useCreateMerchantForm(application);

    return (
        <form onSubmit={handleSubmit} className="mt-8 space-y-6" noValidate>
            {/* SID Verification Banner */}
            {application ? (
                <div className="p-4 rounded-2xl bg-orange-50 border border-orange-200/80 flex items-start gap-3.5 shadow-2xs">
                    <div className="w-9 h-9 rounded-xl bg-brand-orange text-white flex items-center justify-center shrink-0 shadow-xs">
                        <ShieldCheck className="w-5 h-5" />
                    </div>
                    <div className="space-y-1">
                        <div className="text-xs font-bold text-gray-900 flex items-center gap-2 flex-wrap">
                            <span>Formulir Terisi Otomatis dari SIDUTama</span>
                            {application.letter_number && (
                                <span className="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-brand-orange border border-orange-200">
                                    No. SKU: {application.letter_number}
                                </span>
                            )}
                        </div>
                        <p className="text-[11px] text-gray-600 leading-relaxed">
                            Data toko, pemilik, NIK, dan kontak telah diverifikasi oleh Pemerintah Desa Cibenda. Silakan buat password akun pedagang di bawah ini untuk mengaktifkan akun.
                        </p>
                    </div>
                </div>
            ) : (
                <div className="p-4 rounded-2xl bg-amber-50/80 border border-amber-200/90 space-y-2.5 shadow-2xs">
                    <div className="flex items-center gap-2 text-xs font-bold text-amber-900">
                        <AlertCircle className="w-4 h-4 text-amber-600 shrink-0" />
                        <span>Pendaftaran Manual Tanpa SID (Jalur Non-SKU)</span>
                    </div>
                    <p className="text-[11px] text-amber-800 leading-relaxed">
                        Sesuai regulasi Pemerintah Desa Cibenda, pendaftaran mitra tanpa verifikasi Surat Keterangan Usaha (SKU) SIDUTama wajib disertai catatan alasan administratif untuk keperluan audit trail.
                    </p>
                    <div className="pt-1">
                        <label htmlFor="field_manual_reason" className="block text-xs font-semibold text-gray-700 mb-1.5">
                            Alasan Pendaftaran Manual <span className="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="field_manual_reason"
                            rows={2}
                            required
                            value={data.manual_creation_reason}
                            onChange={(e) => setData("manual_creation_reason", e.target.value)}
                            onBlur={() => handleBlur("manual_creation_reason")}
                            placeholder="Contoh: Mitra UMKM binaan khusus desa belum terhubung ke sistem SKU online / pendaftaran offline langsung di kantor desa"
                            className={`w-full px-4 py-2.5 bg-white border rounded-xl text-xs text-gray-800 placeholder:text-gray-400 focus:outline-none focus:bg-white transition ${
                                errors.manual_creation_reason || fieldErrors.manual_creation_reason
                                    ? "border-rose-400 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 bg-rose-50/20"
                                    : "border-gray-300 focus:border-brand-orange focus:ring-1 focus:ring-brand-orange"
                            }`}
                        />
                        {(errors.manual_creation_reason || fieldErrors.manual_creation_reason) && (
                            <p className="flex items-center gap-1.5 text-rose-500 text-[11px] mt-1.5 font-medium">
                                <AlertCircle className="w-3.5 h-3.5 shrink-0" />
                                {errors.manual_creation_reason || fieldErrors.manual_creation_reason}
                            </p>
                        )}
                    </div>
                </div>
            )}
            {/* Store Name & Store Username */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                {/* Store Name */}
                <div>
                    <div className="flex items-center justify-between mb-2">
                        <label htmlFor="field_30" className="block text-xs font-semibold text-gray-700">
                            Nama Toko <span className="text-rose-500">*</span>
                        </label>
                        <span className="text-[11px] text-gray-400">
                            Brand usaha pedagang
                        </span>
                    </div>
                    <div className="relative">
                        <input aria-label="Input field" id="field_30"
                            type="text"
                            required
                            value={data.merchant_name}
                            onChange={(e) =>
                                handleMerchantNameChange(e.target.value)
                            }
                            onBlur={() => handleBlur("merchant_name")}
                            placeholder="Contoh: Toko Udin Sembako"
                            className={`w-full px-4 py-3 bg-surface-muted/60 border rounded-2xl text-xs text-gray-800 placeholder:text-gray-400 focus:outline-none focus:bg-white transition ${errors.merchant_name || fieldErrors.merchant_name
                                ? "border-rose-400 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 bg-rose-50/20"
                                : "border-gray-300/70 focus:border-brand-orange focus:ring-1 focus:ring-brand-orange"
                                }`}
                        />
                    </div>
                    {(errors.merchant_name || fieldErrors.merchant_name) && (
                        <p className="flex items-center gap-1.5 text-rose-500 text-[11px] mt-1.5 font-medium">
                            <AlertCircle className="w-3.5 h-3.5 shrink-0" />
                            {errors.merchant_name || fieldErrors.merchant_name}
                        </p>
                    )}
                </div>

                {/* Username */}
                <div>
                    <div className="flex items-center justify-between mb-2">
                        <label htmlFor="field_100" className="block text-xs font-semibold text-gray-700">
                            Username Toko / URL Slug
                        </label>
                        {data.username && (
                            <span className="text-[11px] font-mono text-brand-orange font-semibold bg-orange-50 px-2 py-0.5 rounded-lg border border-brand-orange/30">
                                @{data.username}
                            </span>
                        )}
                    </div>
                    <div className="relative">
                        <input aria-label="Input field" id="field_100"
                            type="text"
                            value={data.username}
                            onChange={(e) =>
                                handleUsernameChange(e.target.value)
                            }
                            onBlur={() => handleBlur("username")}
                            placeholder="tokoudin (otomatis dari nama toko)"
                            className={`w-full px-4 py-3 bg-surface-muted/60 border rounded-2xl text-xs text-gray-800 placeholder:text-gray-400 focus:outline-none focus:bg-white transition ${errors.username || fieldErrors.username
                                ? "border-rose-400 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 bg-rose-50/20"
                                : "border-gray-300/70 focus:border-brand-orange focus:ring-1 focus:ring-brand-orange"
                                }`}
                        />
                    </div>
                    {errors.username || fieldErrors.username ? (
                        <p className="flex items-center gap-1.5 text-rose-500 text-[11px] mt-1.5 font-medium">
                            <AlertCircle className="w-3.5 h-3.5 shrink-0" />
                            {errors.username || fieldErrors.username}
                        </p>
                    ) : (
                        <p className="text-[11px] text-gray-400 mt-1">
                            Pengenal unik toko (hanya huruf kecil dan angka).
                        </p>
                    )}
                </div>
            </div>

            {/* Owner Full Name & NIK */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                {/* Owner Name */}
                <div>
                    <div className="flex items-center justify-between mb-2">
                        <label htmlFor="field_66" className="block text-xs font-semibold text-gray-700">
                            Nama Pemilik Toko <span className="text-rose-500">*</span>
                        </label>
                        <span className="text-[11px] text-gray-400">
                            Nama lengkap penanggung jawab
                        </span>
                    </div>
                    <div className="relative">
                        <input aria-label="Input field" id="field_66"
                            type="text"
                            required
                            value={data.owner_name}
                            onChange={(e) =>
                                handleOwnerNameChange(e.target.value)
                            }
                            onBlur={() => handleBlur("owner_name")}
                            placeholder="Contoh: Udin Sutarman"
                            className={`w-full px-4 py-3 bg-surface-muted/60 border rounded-2xl text-xs text-gray-800 placeholder:text-gray-400 focus:outline-none focus:bg-white transition ${errors.owner_name || fieldErrors.owner_name
                                ? "border-rose-400 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 bg-rose-50/20"
                                : "border-gray-300/70 focus:border-brand-orange focus:ring-1 focus:ring-brand-orange"
                                }`}
                        />
                    </div>
                    {(errors.owner_name || fieldErrors.owner_name) && (
                        <p className="flex items-center gap-1.5 text-rose-500 text-[11px] mt-1.5 font-medium">
                            <AlertCircle className="w-3.5 h-3.5 shrink-0" />
                            {errors.owner_name || fieldErrors.owner_name}
                        </p>
                    )}
                </div>

                {/* NIK */}
                <div>
                    <div className="flex items-center justify-between mb-2">
                        <label htmlFor="field_nik" className="block text-xs font-semibold text-gray-700">
                            NIK Pemilik Toko <span className="text-rose-500">*</span>
                        </label>
                        <span className="text-[11px] font-mono text-gray-400">
                            {data.nik ? `${data.nik.length}/16 digit` : "16 digit KTP"}
                        </span>
                    </div>
                    <div className="relative">
                        <input aria-label="Input field" id="field_nik"
                            type="text"
                            inputMode="numeric"
                            maxLength={16}
                            required
                            value={data.nik}
                            onChange={(e) =>
                                handleNikChange(e.target.value)
                            }
                            onBlur={() => handleBlur("nik")}
                            placeholder="Contoh: 3218012345670001"
                            className={`w-full px-4 py-3 bg-surface-muted/60 border rounded-2xl text-xs text-gray-800 font-mono placeholder:font-sans placeholder:text-gray-400 focus:outline-none focus:bg-white transition ${errors.nik || fieldErrors.nik
                                ? "border-rose-400 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 bg-rose-50/20"
                                : "border-gray-300/70 focus:border-brand-orange focus:ring-1 focus:ring-brand-orange"
                                }`}
                        />
                    </div>
                    {errors.nik || fieldErrors.nik ? (
                        <p className="flex items-center gap-1.5 text-rose-500 text-[11px] mt-1.5 font-medium">
                            <AlertCircle className="w-3.5 h-3.5 shrink-0" />
                            {errors.nik || fieldErrors.nik}
                        </p>
                    ) : (
                        <p className="text-[11px] text-gray-400 mt-1">
                            Nomor Induk Kependudukan sesuai KTP penanggung jawab.
                        </p>
                    )}
                </div>
            </div>

            {/* Email Address & Phone Number */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                {/* Email Address */}
                <div>
                    <div className="flex items-center justify-between mb-2">
                        <label htmlFor="field_142" className="block text-xs font-semibold text-gray-700">
                            Alamat Email <span className="text-rose-500">*</span>
                        </label>
                        <span className="text-[11px] text-gray-400">
                            Untuk akses login portal
                        </span>
                    </div>
                    <div className="relative">
                        <input aria-label="Input field" id="field_142"
                            type="email"
                            required
                            value={data.email}
                            onChange={(e) =>
                                setData("email", e.target.value)
                            }
                            onBlur={() => handleBlur("email")}
                            placeholder="pedagang@domain.com"
                            className={`w-full px-4 py-3 bg-surface-muted/60 border rounded-2xl text-xs text-gray-800 placeholder:text-gray-400 focus:outline-none focus:bg-white transition ${errors.email || fieldErrors.email
                                ? "border-rose-400 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 bg-rose-50/20"
                                : "border-gray-300/70 focus:border-brand-orange focus:ring-1 focus:ring-brand-orange"
                                }`}
                        />
                    </div>
                    {(errors.email || fieldErrors.email) && (
                        <p className="flex items-center gap-1.5 text-rose-500 text-[11px] mt-1.5 font-medium">
                            <AlertCircle className="w-3.5 h-3.5 shrink-0" />
                            {errors.email || fieldErrors.email}
                        </p>
                    )}
                </div>
                {/* Phone Number */}
                <div>
                    <div className="flex items-center justify-between mb-2">
                        <label htmlFor="field_175" className="block text-xs font-semibold text-gray-700">
                            Nomor Telepon / WhatsApp <span className="text-rose-500">*</span>
                        </label>
                        <span className="text-[11px] text-gray-400">
                            Hanya angka (08xxx / +62xxx)
                        </span>
                    </div>
                    <div className="relative">
                        <input aria-label="Input field" id="field_175"
                            type="tel"
                            inputMode="numeric"
                            required
                            value={data.phone}
                            onChange={(e) =>
                                handlePhoneChange(e.target.value)
                            }
                            onBlur={() => handleBlur("phone")}
                            placeholder="081234567890"
                            className={`w-full px-4 py-3 bg-surface-muted/60 border rounded-2xl text-xs text-gray-800 placeholder:text-gray-400 focus:outline-none focus:bg-white transition ${errors.phone || fieldErrors.phone
                                ? "border-rose-400 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 bg-rose-50/20"
                                : "border-gray-300/70 focus:border-brand-orange focus:ring-1 focus:ring-brand-orange"
                                }`}
                        />
                    </div>
                    {(errors.phone || fieldErrors.phone) && (
                        <p className="flex items-center gap-1.5 text-rose-500 text-[11px] mt-1.5 font-medium">
                            <AlertCircle className="w-3.5 h-3.5 shrink-0" />
                            {errors.phone || fieldErrors.phone}
                        </p>
                    )}
                </div>
            </div>

            {/* Password */}
            <div>
                <div className="flex items-center justify-between mb-2">
                    <label htmlFor="field_210" className="block text-xs font-semibold text-gray-700">
                        Kata Sandi <span className="text-rose-500">*</span>
                    </label>
                    <button
                        type="button"
                        onClick={handleGeneratePassword}
                        className="text-[11px] font-bold text-brand-orange hover:text-brand-orange-dark flex items-center gap-1 transition-colors cursor-pointer"
                    >
                        <Sparkles className="w-3 h-3 text-brand-orange" />
                        Auto-Generate Aman
                    </button>
                </div>
                <div className="relative">
                    <input id="field_210"
                        type={showPassword ? "text" : "password"}
                        required
                        value={data.password}
                        onChange={(e) =>
                            setData("password", e.target.value)
                        }
                        onBlur={() => handleBlur("password")}
                        placeholder="Minimal 8 karakter"
                        className={`w-full pl-4 pr-11 py-3 bg-surface-muted/60 border rounded-2xl text-xs text-gray-800 font-mono placeholder:font-sans placeholder:text-gray-400 focus:outline-none focus:bg-white transition ${errors.password || fieldErrors.password
                            ? "border-rose-400 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 bg-rose-50/20"
                            : "border-gray-300/70 focus:border-brand-orange focus:ring-1 focus:ring-brand-orange"
                            }`}
                    />
                    <button aria-label="Action"
                        type="button"
                        onClick={() => setShowPassword(!showPassword)}
                        className="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 transition-colors p-1"
                    >
                        {showPassword ? (
                            <EyeOff className="w-4 h-4" />
                        ) : (
                            <Eye className="w-4 h-4" />
                        )}
                    </button>
                </div>

                {/* Modular Password Strength Meter */}
                <PasswordStrengthMeter password={data.password} />

                {(errors.password || fieldErrors.password) && (
                    <p className="flex items-center gap-1.5 text-rose-500 text-[11px] mt-1.5 font-medium">
                        <AlertCircle className="w-3.5 h-3.5 shrink-0" />
                        {errors.password || fieldErrors.password}
                    </p>
                )}
            </div>

            {/* Divider Line */}
            <div className="pt-4 border-t border-gray-200/70" />

            {/* Bottom Action Buttons */}
            <div className="flex items-center justify-end gap-3.5">
                <Link
                    href={route("admin.merchants.index")}
                    className="px-6 py-2.5 rounded-xl text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition cursor-pointer shadow-2xs"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    disabled={processing}
                    className="px-7 py-2.5 rounded-xl text-xs font-bold bg-brand-orange text-white hover:bg-brand-orange-dark transition cursor-pointer shadow-sm shadow-brand-orange/30 disabled:opacity-50 flex items-center gap-2"
                >
                    {processing ? "Menyimpan & Mengirim..." : "Simpan & Kirim (Email + WA)"}
                </button>
            </div>
        </form>
    );
}
