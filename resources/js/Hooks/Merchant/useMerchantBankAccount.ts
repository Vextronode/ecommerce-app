import { useState } from "react";
import { useForm } from "@inertiajs/react";
import toast from "react-hot-toast";

interface StoreBankData {
    id: number;
    bank_name: string;
    bank_account_number: string;
    bank_account_holder: string;
}

interface UseMerchantBankAccountOptions {
    store: StoreBankData;
}

export function useMerchantBankAccount({ store }: UseMerchantBankAccountOptions) {
    const [isEditing, setIsEditing] = useState(
        !store.bank_name || !store.bank_account_number || !store.bank_account_holder,
    );

    const { data, setData, post, processing, errors, reset } = useForm({
        bank_name: (store.bank_name || "bca").toLowerCase(),
        bank_account_number: store.bank_account_number || "",
        bank_account_holder: store.bank_account_holder || "",
        password: "",
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route("merchant.withdrawals.update-bank"), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Informasi rekening bank berhasil diperbarui!");
                reset("password");
                setIsEditing(false);
            },
            onError: (errs) => {
                const firstErr = Object.values(errs)[0];
                toast.error(
                    typeof firstErr === "string"
                        ? firstErr
                        : "Gagal menyimpan rekening bank. Periksa inputan kamu.",
                );
            },
        });
    };

    return {
        isEditing,
        setIsEditing,
        data,
        setData,
        processing,
        errors,
        handleSubmit,
    };
}
