import AppLogoIcon from './app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <div className="bg-sidebar-primary text-sidebar-primary-foreground flex aspect-square size-10 items-center justify-center rounded-2xl">
                <AppLogoIcon className="size-5" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="truncate leading-none font-extrabold">SIMPEL-DESA</span>
                <span className="text-muted-foreground mt-1 truncate text-xs leading-none">Monitoring pelayanan</span>
            </div>
        </>
    );
}
