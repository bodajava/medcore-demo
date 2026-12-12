"use client"

import { useTheme } from "next-themes"
import { Toaster as Sonner, type ToasterProps } from "sonner"

type SonnerTheme = NonNullable<ToasterProps["theme"]>

function isSonnerTheme(theme: string | undefined): theme is SonnerTheme {
  return theme === "light" || theme === "dark" || theme === "system"
}

interface SonnerCustomStyle extends React.CSSProperties {
  "--normal-bg"?: string
  "--normal-text"?: string
  "--normal-border"?: string
}

const Toaster = ({
  theme: themeOverride,
  style,
  ...props
}: ToasterProps) => {
  const { theme } = useTheme()
  const appTheme: SonnerTheme = isSonnerTheme(theme) ? theme : "system"
  const resolvedTheme: SonnerTheme = themeOverride ?? appTheme

  const toasterStyle: SonnerCustomStyle = {
    "--normal-bg": "var(--popover)",
    "--normal-text": "var(--popover-foreground)",
    "--normal-border": "var(--border)",
    ...style,
  }

  return (
    <Sonner
      className="toaster group"
      {...props}
      theme={resolvedTheme}
      style={toasterStyle}
    />
  )
}

export { Toaster }
