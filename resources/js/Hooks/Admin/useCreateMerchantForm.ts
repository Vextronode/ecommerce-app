import React, { useState, useMemo } from "react";
import { useForm } from "@inertiajs/react";
import toast from "react-hot-toast";

export const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
export const PHONE_REGEX = /^(\+62|62|08)[0-9]{7,13}$/;
export const NIK_REGEX = /^[0-9]{16}$/;

export interface ApplicationInitialData {
    business_ref: string;
    business_name: string;
    business_activity?: string;
    name: string;
    nik: string;
    email: string;
    phone: string;
    address?: string;
    category?: string;
    category_label?: string;
    letter_number?: string;
}

export function useCreateMerchantForm(initialApplication?: ApplicationInitialData | null) {
    const autoSlug = (initialApplication?.business_name || "")
        .toLowerCase()
        .replace(/[^a-z0-9]/g, "")
        .slice(0, 30);

    const { data, setData, post, processing, errors } = useForm({
        merchant_name: initialApplication?.business_name || "",
        owner_name: initialApplication?.name || "",
        nik: initialApplication?.nik || "",
        username: autoSlug,
        email: initialApplication?.email || "",
        phone: initialApplication?.phone || "",
        password: "",
        business_ref: initialApplication?.business_ref || "",
        manual_creation_reason: "",
    });

    const [showPassword, setShowPassword] = useState(false);
    const [touched, setTouched] = useState<Record<string, boolean>>({});

    // Client-side validation
    const fieldErrors = useMemo(() => {
        const errs: Record<string, string> = {};

        if (touched.merchant_name) {
            if (!data.merchant_name.trim()) {
                errs.merchant_name = "Nama toko wajib diisi.";
            } else if (data.merchant_name.trim().length < 3) {
                errs.merchant_name = "Nama toko minimal 3 karakter.";
            }
        }

        if (touched.owner_name) {
            if (!data.owner_name.trim()) {
                errs.owner_name = "Nama lengkap pemilik wajib diisi.";
            } else if (data.owner_name.trim().length < 3) {
                errs.owner_name = "Nama pemilik minimal 3 karakter.";
            }
        }

        if (touched.nik) {
            if (!data.nik.trim()) {
                errs.nik = "NIK pemilik toko wajib diisi.";
            } else if (!NIK_REGEX.test(data.nik.trim())) {
                errs.nik = "NIK harus terdiri dari 16 digit angka.";
            }
        }

        if (touched.email) {
            if (!data.email.trim()) {
                errs.email = "Alamat email wajib diisi.";
            } else if (!EMAIL_REGEX.test(data.email.trim())) {
                errs.email = "Format email tidak valid (contoh: nama@domain.com).";
            }
        }

        if (touched.phone) {
            if (!data.phone.trim()) {
                errs.phone = "Nomor telepon / WhatsApp wajib diisi.";
            } else if (!PHONE_REGEX.test(data.phone.trim())) {
                errs.phone =
                    "Gunakan format nomor telepon Indonesia (contoh: 081234567890 atau +6281234567890).";
            }
        }

        if (touched.password) {
            if (!data.password) {
                errs.password = "Password akun wajib diisi.";
            } else if (data.password.length < 8) {
                errs.password = "Password minimal terdiri dari 8 karakter.";
            }
        }

        if (touched.username && data.username.trim()) {
            if (data.username.trim().length < 3) {
                errs.username = "Username minimal 3 karakter.";
            } else if (!/^[a-z0-9_\-\.]+$/i.test(data.username.trim())) {
                errs.username = "Username hanya boleh huruf, angka, (-), (_), dan (.).";
            }
        }

        if (!data.business_ref && touched.manual_creation_reason) {
            if (!data.manual_creation_reason?.trim()) {
                errs.manual_creation_reason = "Alasan pendaftaran manual wajib diisi.";
            } else if (data.manual_creation_reason.trim().length < 5) {
                errs.manual_creation_reason = "Alasan pendaftaran manual minimal 5 karakter.";
            }
        }

        return errs;
    }, [data, touched]);

    // Input handlers with auto-sanitization
    const handleMerchantNameChange = (val: string) => {
        setData("merchant_name", val);
        if (!touched.username) {
            const newSlug = val
                .toLowerCase()
                .replace(/[^a-z0-9]/g, "")
                .slice(0, 30);
            setData((prev) => ({ ...prev, merchant_name: val, username: newSlug }));
        }
    };

    const handleOwnerNameChange = (val: string) => {
        setData("owner_name", val);
    };

    const handleNikChange = (val: string) => {
        const sanitized = val.replace(/[^0-9]/g, "").slice(0, 16);
        setData("nik", sanitized);
    };

    const handleUsernameChange = (val: string) => {
        const sanitized = val.toLowerCase().replace(/[^a-z0-9_\-\.]/g, "");
        setData("username", sanitized);
    };

    const handlePhoneChange = (val: string) => {
        let sanitized = val.replace(/[^0-9+]/g, "");
        if (sanitized.indexOf("+") > 0) {
            sanitized = sanitized.replace(/\+/g, "");
        }
        setData("phone", sanitized);
    };

    const handleGeneratePassword = () => {
        const uppers = "ABCDEFGHJKLMNPQRSTUVWXYZ";
        const lowers = "abcdefghijkmnpqrstuvwxyz";
        const numbers = "23456789";
        const specials = "!@#$%^&*";
        const all = uppers + lowers + numbers + specials;

        // sumber acak kriptografis; Math.random() tidak aman untuk kata sandi.
        const randomIndex = (max: number) => {
            const buffer = new Uint32Array(1);
            window.crypto.getRandomValues(buffer);
            return buffer[0] % max;
        };

        const pick = (chars: string) => chars.charAt(randomIndex(chars.length));

        let gen = pick(uppers) + pick(lowers) + pick(numbers) + pick(specials);
        for (let i = 0; i < 8; i++) {
            gen += pick(all);
        }

        // Fisher-Yates shuffle: acak tanpa bias distribusi seperti sort(() => 0.5 - Math.random())
        const chars = gen.split("");
        for (let i = chars.length - 1; i > 0; i--) {
            const j = randomIndex(i + 1);
            [chars[i], chars[j]] = [chars[j], chars[i]];
        }
        gen = chars.join("");

        setData("password", gen);
        setShowPassword(true);
        setTouched((prev) => ({ ...prev, password: true }));
        toast.success("Password aman berhasil dibuat dan diterapkan!");
    };

    const handleBlur = (field: string) => {
        setTouched((prev) => ({ ...prev, [field]: true }));
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        setTouched({
            merchant_name: true,
            owner_name: true,
            nik: true,
            username: true,
            email: true,
            phone: true,
            password: true,
        });

        if (!data.merchant_name.trim()) {
            toast.error("Nama toko wajib diisi.");
            return;
        }

        if (!data.owner_name.trim()) {
            toast.error("Nama lengkap pemilik wajib diisi.");
            return;
        }

        if (!data.nik.trim()) {
            toast.error("NIK pemilik toko wajib diisi.");
            return;
        }

        if (!NIK_REGEX.test(data.nik.trim())) {
            toast.error("NIK harus terdiri dari 16 digit angka.");
            return;
        }

        if (!data.email.trim() || !EMAIL_REGEX.test(data.email.trim())) {
            toast.error("Alamat email tidak valid. Periksa kembali.");
            return;
        }

        if (!data.phone.trim()) {
            toast.error("Nomor telepon / WhatsApp wajib diisi.");
            return;
        }

        if (!PHONE_REGEX.test(data.phone.trim())) {
            toast.error("Format nomor telepon tidak sesuai.");
            return;
        }

        if (!data.password || data.password.length < 8) {
            toast.error("Password minimal 8 karakter.");
            return;
        }

        if (!data.business_ref && (!data.manual_creation_reason || data.manual_creation_reason.trim().length < 5)) {
            toast.error("Alasan pendaftaran manual tanpa SID wajib diisi minimal 5 karakter.");
            return;
        }

        post(route("admin.merchants.store"), {
            onSuccess: (page) => {
                const flash = (page?.props as any)?.flash;
                toast.success(
                    flash?.success || "Akun pedagang dan toko berhasil didaftarkan!"
                );
                if (flash?.merchant_share?.wa_url) {
                    window.open(
                        flash.merchant_share.wa_url,
                        "_blank",
                        "noopener,noreferrer"
                    );
                }
            },
            onError: (errs) => {
                const firstErr = Object.values(errs)[0];
                toast.error(
                    typeof firstErr === "string"
                        ? firstErr
                        : "Gagal membuat akun pedagang. Periksa input formulir.",
                );
            },
        });
    };

    return {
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
    };
}
