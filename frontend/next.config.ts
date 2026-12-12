import path from "path";
import type { NextConfig } from "next";

const isVercel = Boolean(process.env.VERCEL || process.env.VERCEL_ENV);

const nextConfig: NextConfig = {
  ...(isVercel ? {} : { output: "standalone", outputFileTracingRoot: path.join(__dirname) }),
  reactStrictMode: false,
  allowedDevOrigins: ['127.0.0.1', 'localhost', 'frontend'],
};

export default nextConfig;
