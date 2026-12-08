#!/bin/bash
# MinGW-w64 Installation Script for C++ Windows Cross-Compilation

echo "Installing MinGW-w64 for Windows cross-compilation..."

# Check if running as root
if [ "$EUID" -ne 0 ]; then 
    echo "Please run as root (use sudo)"
    exit 1
fi

# Update package list
apt-get update

# Install MinGW-w64
apt-get install -y g++-mingw-w64-x86-64

# Verify installation
if command -v x86_64-w64-mingw32-g++ &> /dev/null; then
    echo "✓ MinGW-w64 installed successfully!"
    x86_64-w64-mingw32-g++ --version
else
    echo "✗ Installation failed. Please install manually:"
    echo "  apt-get install -y g++-mingw-w64-x86-64"
    exit 1
fi

echo ""
echo "Setup complete! You can now build Windows executables from C++ source."

