// Render the original website logo mark (from assets/logo.png) into launcher
// sizes for Android, iOS and web. Run from mobile/: swift scripts/generate-launcher-icons.swift
import AppKit
import ImageIO
import UniformTypeIdentifiers

let input = URL(fileURLWithPath: "assets/logo.png")
guard let source = CGImageSourceCreateWithURL(input as CFURL, nil),
      let logo = CGImageSourceCreateImageAtIndex(source, 0, nil),
      let mark = logo.cropping(to: CGRect(x: 0, y: 0, width: 256, height: 256)) else {
    fatalError("Couldn't read the official logo")
}

func icon(_ size: Int, path: String, maskable: Bool = false) {
    let space = CGColorSpace(name: CGColorSpace.sRGB)!
    let context = CGContext(data: nil, width: size, height: size,
        bitsPerComponent: 8, bytesPerRow: 0, space: space,
        bitmapInfo: CGImageAlphaInfo.noneSkipLast.rawValue)!
    context.setFillColor(CGColor(red: 248/255, green: 244/255, blue: 233/255, alpha: 1))
    context.fill(CGRect(x: 0, y: 0, width: size, height: size))
    // The cropped mark occupies ~82% of its source square; the maskable
    // version fits inside the essential safe area on all launcher shapes.
    let extent = CGFloat(size) * (maskable ? 0.64 : 0.86)
    let offset = (CGFloat(size) - extent) / 2
    context.interpolationQuality = .high
    context.draw(mark, in: CGRect(x: offset, y: offset, width: extent, height: extent))
    let output = URL(fileURLWithPath: path)
    let destination = CGImageDestinationCreateWithURL(output as CFURL,
        UTType.png.identifier as CFString, 1, nil)!
    CGImageDestinationAddImage(destination, context.makeImage()!, nil)
    precondition(CGImageDestinationFinalize(destination), "Can't write \(path)")
}

for (density, size) in [("mdpi", 48), ("hdpi", 72), ("xhdpi", 96), ("xxhdpi", 144), ("xxxhdpi", 192)] {
    icon(size, path: "android/app/src/main/res/mipmap-\(density)/ic_launcher.png")
}
for name in ["Icon-192.png", "Icon-512.png", "Icon-maskable-192.png", "Icon-maskable-512.png"] {
    icon(name.contains("192") ? 192 : 512, path: "web/icons/\(name)", maskable: name.contains("maskable"))
}
icon(32, path: "web/favicon.png")
let ios = "ios/Runner/Assets.xcassets/AppIcon.appiconset"
for name in try FileManager.default.contentsOfDirectory(atPath: ios) where name.hasSuffix(".png") {
    let path = "\(ios)/\(name)"
    let input = CGImageSourceCreateWithURL(URL(fileURLWithPath: path) as CFURL, nil)!
    let width = CGImageSourceCreateImageAtIndex(input, 0, nil)!.width
    icon(width, path: path)
}
