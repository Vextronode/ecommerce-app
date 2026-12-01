import React, { ReactNode } from "react";
import { Toaster } from "react-hot-toast";

interface Props {
    children: ReactNode;
}

export default function MerchantAuthLayout({ children }: Props) {
    return (
        <div className="min-h-screen w-full bg-surface-muted flex items-center justify-center p-3 sm:p-5 lg:p-6 font-sans overflow-x-hidden">
            <Toaster position="top-right" containerStyle={{ zIndex: 9999999 }} />
            <div className="w-full max-w-md lg:max-w-5xl xl:max-w-6xl h-auto bg-white rounded-3xl lg:rounded-4xl shadow-2xl shadow-slate-400/30 border border-gray-200/70 overflow-hidden flex flex-col my-auto">
                {children}
            </div>
        </div>
    );
}
