import SwiftUI
import UIKit

enum KtTheme {
    static let green = Color(uiColor: UIColor { traits in
        traits.userInterfaceStyle == .dark
            ? UIColor(red: 52/255, green: 211/255, blue: 153/255, alpha: 1)
            : UIColor(red: 36/255, green: 114/255, blue: 56/255, alpha: 1)
    })
    static let greenDark = Color(red: 27/255, green: 90/255, blue: 43/255)
    static let greenSoft = Color(uiColor: UIColor { traits in
        traits.userInterfaceStyle == .dark
            ? UIColor(red: 18/255, green: 48/255, blue: 34/255, alpha: 1)
            : UIColor(red: 232/255, green: 245/255, blue: 233/255, alpha: 1)
    })
    static let yellow = Color(red: 245/255, green: 197/255, blue: 24/255)
    static let yellowText = Color(uiColor: UIColor { traits in
        traits.userInterfaceStyle == .dark
            ? UIColor(red: 252/255, green: 211/255, blue: 77/255, alpha: 1)
            : UIColor(red: 92/255, green: 69/255, blue: 0/255, alpha: 1)
    })
    static let blueVerified = Color(uiColor: UIColor { traits in
        traits.userInterfaceStyle == .dark
            ? UIColor(red: 96/255, green: 165/255, blue: 250/255, alpha: 1)
            : UIColor(red: 11/255, green: 99/255, blue: 184/255, alpha: 1)
    })
    static let background = Color(uiColor: UIColor { traits in
        traits.userInterfaceStyle == .dark
            ? UIColor(red: 10/255, green: 13/255, blue: 16/255, alpha: 1)
            : UIColor(red: 244/255, green: 246/255, blue: 248/255, alpha: 1)
    })
    static let cardBackground = Color(uiColor: UIColor { traits in
        traits.userInterfaceStyle == .dark
            ? UIColor(red: 22/255, green: 27/255, blue: 32/255, alpha: 1)
            : UIColor.white
    })
    static let border = Color(uiColor: UIColor { traits in
        traits.userInterfaceStyle == .dark
            ? UIColor(red: 38/255, green: 46/255, blue: 56/255, alpha: 1)
            : UIColor(red: 226/255, green: 232/255, blue: 240/255, alpha: 1)
    })
}
