#!/bin/bash
# Install Clang for Windows cross-compilation

echo "Installing Clang for Windows cross-compilation..."

if [ "$EUID" -ne 0 ]; then 
    echo "Please run as root (use sudo)"
    exit 1
fi

apt-get update
apt-get install -y clang

# Verify installation
if command -v clang++ &> /dev/null; then
    echo "✓ Clang installed successfully!"
    clang++ --version
    echo ""
    echo "Clang can now be used for Windows cross-compilation."
    echo "It will use MinGW-w64 runtime if available."
else
    echo "✗ Installation failed"
    exit 1
fi

