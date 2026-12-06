export default function AppLogo() {
    return (
        <picture className="contents">
            <source srcSet="/logo5.webp" type="image/webp" />
            <img src="/logo5.png" alt="logo" className="h-14 w-auto object-contain" />
        </picture>
    );
}
