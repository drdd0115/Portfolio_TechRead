import { useState, type ReactNode } from "react";
import Sidebar from "./Sidebar";
import { Menu } from "lucide-react";

type AppLayoutProps = {
    children: ReactNode;
}

/**
 * 認証後のReact画面で共通利用するレイアウト。
 *
 * デスクトップでは固定サイドバー、モバイルではヘッダーから開くメニューに切り替える。
 */
export default function AppLayout({ children }: AppLayoutProps) {
    const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);

    return (
        <>
            <div className="flex h-screen bg-[#F5F5F7] text-[#1D1D1F]">
                <Sidebar
                    isMobileMenuOpen={isMobileMenuOpen}
                    onCloseMobileMenu={() => setIsMobileMenuOpen(false)}
                />

                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="flex h-14 items-center justify-between border-b border-[#E5E5E7] bg-white px-4 md:hidden">
                        <div>
                            <h1 className="text-base font-semibold text-[#1D1D1F]">TechRead</h1>
                        </div>

                        <button
                            type="button"
                            onClick={() => setIsMobileMenuOpen(true)}
                            className="inline-flex h-10 w-10 items-center justify-center rounded-lg text-[#6E6E73] hover:bg-[#F5F5F7]"
                            aria-label="メニューを開く">
                            <Menu className="h-5 w-5" />
                        </button>
                    </header>

                    <main className="min-h-0 flex-1 overflow-y-auto">
                        {children}
                    </main>
                </div>
            </div>
        </>
    )
}
