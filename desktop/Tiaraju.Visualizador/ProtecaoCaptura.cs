using System.Runtime.InteropServices;

namespace Tiaraju.Visualizador;

public static class ProtecaoCaptura
{
    private const uint ExcluirDaCaptura = 0x00000011;

    public static bool Aplicar(IntPtr janela)
    {
        if (janela == IntPtr.Zero)
        {
            return false;
        }

        return SetWindowDisplayAffinity(janela, ExcluirDaCaptura);
    }

    [DllImport("user32.dll")]
    private static extern bool SetWindowDisplayAffinity(IntPtr hWnd, uint dwAffinity);
}
