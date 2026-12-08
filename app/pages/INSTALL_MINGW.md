# Installing MinGW-w64 for C++ Windows Cross-Compilation

To build Windows executables from your Linux server, you need to install MinGW-w64.

## Ubuntu/Debian Installation:

```bash
sudo apt-get update
sudo apt-get install -y g++-mingw-w64-x86-64
```

## Verify Installation:

```bash
x86_64-w64-mingw32-g++ --version
```

## What This Does:

- Installs the MinGW-w64 cross-compiler that can build Windows executables (.exe files) from Linux
- The PHP script will automatically detect and use this compiler
- Your C++ source code will be compiled into a Windows executable that users can download

## Notes:

- Replace `stub_template.cpp` with your actual C++ source code
- Make sure your C++ code includes the `AUTHENTICATION_HERE` placeholder
- The compiled .exe will be statically linked and optimized for size

