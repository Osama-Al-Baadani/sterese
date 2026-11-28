import { Megaphone } from "lucide-react";

export default function AnnouncementBar({ text }: { text: string }) {
  return (
    <div className="border-b border-gold-500/20 bg-navy-950 py-2 text-center text-xs font-semibold text-white/95 sm:text-sm">
      <p className="mx-auto flex max-w-7xl items-center justify-center gap-2 px-4">
        <Megaphone className="h-4 w-4 shrink-0 text-gold-400" aria-hidden />
        {text}
      </p>
    </div>
  );
}
