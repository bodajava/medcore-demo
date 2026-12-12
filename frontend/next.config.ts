import path from "path";
import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  output: "standalone",
  outputFileTracingRoot: path.join(__dirname),
  reactStrictMode: false,
  allowedDevOrigins: ['127.0.0.1', 'localhost', 'frontend'],
};

export default nextConfig;
