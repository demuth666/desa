import AppLogoIcon from './app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <span className="flex size-12 shrink-0 items-center justify-center group-data-[collapsible=icon]:size-9">
                <AppLogoIcon className="size-12 group-data-[collapsible=icon]:size-9" />
            </span>
            <div className="ml-1 grid flex-1 text-left group-data-[collapsible=icon]:hidden">
                <span className="truncate text-[13px] leading-none font-semibold tracking-[0.01em]">SIMPEL-DESA</span>
                <span className="text-muted-foreground mt-1.5 truncate text-[11px] leading-none">Monitoring pelayanan desa</span>
            </div>
        </>
    );
}
