import type { Metadata, Viewport } from "next";
import "./globals.css";
import { Toaster } from "@/components/ui/sonner";
import { ThemeProvider } from "@/components/layout/theme-provider";
import { PWAProvider } from "@/components/pwa/pwa-provider";
import { DemoBootstrap } from "@/components/demo/demo-bootstrap";

export const metadata: Metadata = {
  title: {
    default: "MedCore ERP - Enterprise Healthcare Management Platform",
    template: "%s | MedCore ERP",
  },
  description: "Comprehensive Hospital Information System (HIS), Electronic Medical Records (EMR), Laboratory Information System (LIS), and more. Built by idiibi.",
  keywords: ["Medical ERP", "HIS", "EMR", "Healthcare", "idiibi", "Hospital Management", "PWA", "Telemedicine"],
  authors: [{ name: "idiibi" }],
  creator: "idiibi",
  publisher: "idiibi",
  manifest: "/manifest.json",
  applicationName: "MedCore ERP",
  appleWebApp: {
    capable: true,
    statusBarStyle: "default",
    title: "MedCore ERP",
  },
  formatDetection: {
    telephone: false,
    address: false,
    email: false,
  },
  icons: {
    icon: [
      { url: "/icons/favicon-32.png", sizes: "32x32", type: "image/png" },
      { url: "/icons/favicon-16.png", sizes: "16x16", type: "image/png" },
      { url: "/icons/icon.svg", sizes: "any", type: "image/svg+xml" },
    ],
    apple: [
      { url: "/icons/apple-touch-icon.png", sizes: "180x180" },
    ],
    shortcut: ["/icons/favicon-32.png"],
  },
  openGraph: {
    title: "MedCore ERP - Enterprise Healthcare Platform",
    description: "Comprehensive Hospital Information System (HIS), EMR, LIS by idiibi.",
    type: "website",
    siteName: "MedCore ERP",
    images: [{ url: "/icons/icon-512.png", width: 512, height: 512 }],
  },
  twitter: {
    card: "summary_large_image",
    title: "MedCore ERP",
    description: "Enterprise Healthcare Management Platform by idiibi",
    images: ["/icons/icon-512.png"],
  },
};

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
  maximumScale: 5,
  userScalable: true,
  themeColor: [
    { media: "(prefers-color-scheme: light)", color: "#038387" },
    { media: "(prefers-color-scheme: dark)", color: "#022729" },
  ],
  viewportFit: "cover",
  colorScheme: "light dark",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en" suppressHydrationWarning className="overflow-x-hidden">
      <head>
        <meta name="mobile-web-app-capable" content="yes" />
        <meta name="apple-mobile-web-app-capable" content="yes" />
        <meta name="apple-mobile-web-app-status-bar-style" content="default" />
        <meta name="apple-mobile-web-app-title" content="MedCore ERP" />
        <meta name="application-name" content="MedCore ERP" />
        <meta name="format-detection" content="telephone=no" />
        <meta name="msapplication-TileColor" content="#038387" />
        <meta name="msapplication-tap-highlight" content="no" />
      </head>
      <body
        className="antialiased bg-background text-foreground overflow-x-hidden"
      >
        <DemoBootstrap />
        <ThemeProvider
          attribute="class"
          defaultTheme="light"
          enableSystem
          disableTransitionOnChange
        >
          <PWAProvider>
            {children}
            <Toaster />
          </PWAProvider>
        </ThemeProvider>
      </body>
    </html>
  );
}
