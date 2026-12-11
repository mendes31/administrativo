namespace Tiaraju.Visualizador;

public static class ProtocoloAbertura
{
    public static string? ExtrairCodigo(string[] args)
    {
        foreach (var arg in args)
        {
            if (!arg.StartsWith("tiaraju:", StringComparison.OrdinalIgnoreCase))
            {
                continue;
            }

            var interrogacao = arg.IndexOf('?');
            if (interrogacao < 0)
            {
                return null;
            }

            var pares = arg[(interrogacao + 1)..].Split('&', StringSplitOptions.RemoveEmptyEntries);
            foreach (var par in pares)
            {
                var pedacos = par.Split('=', 2);
                if (pedacos.Length == 2 && pedacos[0].Equals("codigo", StringComparison.OrdinalIgnoreCase))
                {
                    return Uri.UnescapeDataString(pedacos[1]);
                }
            }
        }

        return null;
    }
}
